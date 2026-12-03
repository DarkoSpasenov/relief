/* ============================================================
   LE RELIEF — CONFIGURATION
   Le seul fichier à modifier pour les coordonnées et le formulaire.
   (Les réalisations s'ajoutent directement dans index.html,
    section "RÉALISATIONS", où un bloc modèle est commenté.)
   ============================================================ */

window.DS_CONFIG = {

  /* --- 1. E-MAIL PROFESSIONNEL --------------------------------------- */
  contactEmail: ['info', 'lerelief.ch'].join('@'),   // écrit en deux morceaux : invisible pour les robots qui aspirent les adresses

  /* --- 2. TÉLÉPHONE (optionnel) --------------------------------------
     Laisse vide pour ne rien afficher.
     Exemple : phone: '+41 79 000 00 00'                                 */
  phone: '',

  /* --- 3. RÉSEAUX SOCIAUX (optionnels) -------------------------------
     Laisse vide pour masquer le lien.
     Exemple : instagram: 'https://instagram.com/dsdigitalstudio'         */
  instagram: '',
  facebook: '',
  linkedin: '',

  /* --- 4. FORMULAIRE --------------------------------------------------
     Endpoint Formspree utilisé par le formulaire de contact.
     Les demandes sont configurées côté Formspree pour arriver sur
     l'adresse e-mail du studio.                                              */
  formspreeEndpoint: 'https://formspree.io/f/xzebjypp',

  /* --- 5. PLACES LIBRES (affichées sur l'accueil et au contact) -------
     places : nombre de projets qu'on peut encore prendre (0 = on cache).
     mois   : numéro du mois (1 = janvier … 12 = décembre).
              Laisse 0 pour afficher automatiquement le mois prochain.  */
  disponibilite: { places: 0, mois: 0 }

};
