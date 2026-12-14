<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    // Objets proposés dans le formulaire de téléchargement du CV
    private const OBJETS_CV = [
        'alternance' => 'Proposition d\'alternance',
        'stage' => 'Proposition de stage',
        'scolaire' => 'Évaluation / jury (IUT)',
        'collaboration' => 'Collaboration, projet',
        'autre' => 'Autre',
    ];

    // Formats de CV proposés : clé => [fichier dans public/documents, type MIME]
    private const FORMATS_CV = [
        'pdf' => ['CV_Manal_Ferdaoui.pdf', 'application/pdf'],
        'word' => ['CV_Manal_Ferdaoui.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    ];

    #[Route('/', name: 'app_home')] // On met '/' pour que ce soit la page par défaut
    public function index(): Response
    {
        return $this->render('home/index.html.twig');
    }

    #[Route('/en-savoir-plus', name: 'app_about_more')]
    public function aboutMore(): Response
    {
        return $this->render('home/about_more.html.twig');
    }

    #[Route('/competences', name: 'app_competences')]
    public function competences(): Response
    {
        return $this->render('home/competences.html.twig');
    }

    #[Route('/cv', name: 'app_cv')]
    public function cv(): Response
    {
        return $this->renderCv();
    }

    #[Route('/cv/telecharger', name: 'app_cv_telecharger', methods: ['POST'])]
    public function cvTelecharger(Request $request): Response
    {
        $champs = [
            'nom' => $this->nettoyer($request->request->get('nom'), 80),
            'prenom' => $this->nettoyer($request->request->get('prenom'), 80),
            'email' => $this->nettoyer($request->request->get('email'), 150),
            'organisation' => $this->nettoyer($request->request->get('organisation'), 120),
            'objet' => (string) $request->request->get('objet'),
            'message' => $this->nettoyer($request->request->get('message'), 500),
            'format' => (string) $request->request->get('format'),
        ];

        // Champ piège invisible : seuls les robots le remplissent
        if ('' !== trim((string) $request->request->get('site_web'))) {
            return $this->redirectToRoute('app_cv');
        }

        $erreurs = [];
        if (!$this->isCsrfTokenValid('cv_telecharger', (string) $request->request->get('_token'))) {
            $erreurs[] = 'Votre session a expiré. Rechargez la page puis réessayez.';
        }
        if ('' === $champs['nom']) {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if ('' === $champs['prenom']) {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($champs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = 'L\'adresse email n\'est pas valide.';
        }
        if (!isset(self::OBJETS_CV[$champs['objet']])) {
            $erreurs[] = 'Choisissez l\'objet de votre demande.';
        }
        if (!isset(self::FORMATS_CV[$champs['format']])) {
            $erreurs[] = 'Choisissez un format (PDF ou Word).';
        }
        if (!$request->request->getBoolean('accord')) {
            $erreurs[] = 'Vous devez accepter l\'enregistrement de ces informations.';
        }

        [$fichier, $mime] = self::FORMATS_CV[$champs['format']] ?? [null, null];
        $chemin = null !== $fichier ? $this->getParameter('kernel.project_dir').'/public/documents/'.$fichier : null;
        if (!$erreurs && (null === $chemin || !is_file($chemin))) {
            $erreurs[] = 'Ce fichier n\'est pas disponible pour le moment.';
        }

        if ($erreurs) {
            return $this->renderCv($erreurs, $champs, 422);
        }

        $this->enregistrerDemande($champs);

        $reponse = new BinaryFileResponse($chemin);
        $reponse->headers->set('Content-Type', $mime);
        $reponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $fichier);

        return $reponse;
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(): Response
    {
        return $this->render('home/contact.html.twig');
    }

    #[Route('/outils', name: 'app_outils')]
    public function outils(): Response
    {
        return $this->render('home/outils.html.twig');
    }

    private function renderCv(array $erreurs = [], array $valeurs = [], int $statut = 200): Response
    {
        return $this->render('home/cv.html.twig', [
            'erreurs' => $erreurs,
            'valeurs' => $valeurs,
            'objets' => self::OBJETS_CV,
        ], new Response('', $statut));
    }

    private function nettoyer(mixed $valeur, int $longueurMax): string
    {
        $texte = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $valeur)) ?? '');

        return mb_substr($texte, 0, $longueurMax);
    }

    /**
     * Ajoute la demande dans var/demandes_cv.csv (ce dossier n'est pas accessible depuis le site).
     */
    private function enregistrerDemande(array $champs): void
    {
        $dossier = $this->getParameter('kernel.project_dir').'/var';
        $fichier = $dossier.'/demandes_cv.csv';
        $nouveau = !is_file($fichier);

        // Évite qu'Excel exécute une cellule qui commence par = + - @
        $securiser = static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        $ligne = [
            (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d H:i:s'),
            $securiser($champs['nom']),
            $securiser($champs['prenom']),
            $securiser($champs['email']),
            $securiser($champs['organisation']),
            self::OBJETS_CV[$champs['objet']],
            $securiser($champs['message']),
            $champs['format'],
        ];

        $poignee = @fopen($fichier, 'ab');
        if (false === $poignee) {
            return; // on ne bloque pas le téléchargement si l'écriture échoue
        }
        if (flock($poignee, LOCK_EX)) {
            if ($nouveau) {
                fputcsv($poignee, ['date', 'nom', 'prenom', 'email', 'organisation', 'objet', 'message', 'format'], ';');
            }
            fputcsv($poignee, $ligne, ';');
            flock($poignee, LOCK_UN);
        }
        fclose($poignee);
    }
}