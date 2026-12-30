import { Controller } from '@hotwired/stimulus';

/*
* The following line makes this controller "lazy": it won't be downloaded until needed
* See https://symfony.com/bundles/StimulusBundle/current/index.html#lazy-stimulus-controllers
*/

/* stimulusFetch: 'lazy' */
export default class extends Controller {

    initialize() {
        // Called once when the controller is first instantiated (per element)

        // Here you can initialize variables, create scoped callables for event
        // listeners, instantiate external libraries, etc.
        // this._fooBar = this.fooBar.bind(this)
    }

    connect() {
        // Called every time the controller is connected to the DOM
        // (on page load, when it's added to the DOM, moved in the DOM, etc.)

        // Here you can add event listeners on the element or target elements,
        // add or remove classes, attributes, dispatch custom events, etc.
        // this.fooTarget.addEventListener('click', this._fooBar)
        // le JS marche : on calcule le prix dès l'ouverture de la page (menu deja choisi, champs deja remplis si le form revient avec une erreur)
        // sans JS, ce code ne tourne pas -> texte affiché : le texte fixe de la zone
        this.calculer();

    }
    calculer() {
        // 1. au "change" : lire tous les champs du form (name => valeur)
        // voir 'data-action': 'change->prix-commande#calculer'
        const donnees = new FormData(this.element);

        // 2. garder que les chanps qui servent à calculer le prix (prix() : CommandeController)
        // à gauche : nom attendu par prix(), à droite : name du champ dans le HTML: symfo crée le form et écrit commande[nomDuChamp]
        const params = new URLSearchParams({
            nbPersonnes: donnees.get('commande[nbPersonnes]'),
            adresse: donnees.get('commande[adresseLivraison]'),
            codePostal: donnees.get('commande[codePostal]'),
            ville: donnees.get('commande[villeLivraison]'),
        });
        //console.log(params.toString());

        // 3. menu choisi dans la liste (potentiellement différent de celui dans l'url)
        const idMenu = donnees.get('commande[menu]');

        // 4. /!\/!\/!\ adresse de la route prix() /!\ même chemin que son #[Route] dans CommandeController : A changer ici aussi si la route change
        const url = '/menus/' + idMenu + '/commander/prix?' + params.toString();

        // demander au serveur le morceau de HTML du prix (route prix() -> _prix.html.twig)
        fetch(url)
            .then(reponse => reponse.text()) // la réponse entière ; .text lit seulement le CORPS (le html)
            .then(html => {
                // innerHTML lit le texte comme du html -> ok seulement si la réposne vient de mon serveur
                // _prix.html.twig = données échapées par twig
                document.getElementById('recap-prix').innerHTML = html;
            })



    }

    // Add custom controller actions here
    // fooBar() { this.fooTarget.classList.toggle(this.bazClass) }

    disconnect() {
        // Called anytime its element is disconnected from the DOM
        // (on page change, when it's removed from or moved in the DOM, etc.)

        // Here you should remove all event listeners added in "connect()" 
        // this.fooTarget.removeEventListener('click', this._fooBar)
    }
}
