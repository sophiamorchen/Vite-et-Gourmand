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

        // dernière adresse demandée au serveur (aucune au départ)
        this.derniereUrl = null;
    }

    connect() {
        // Called every time the controller is connected to the DOM
        // (on page load, when it's added to the DOM, moved in the DOM, etc.)

        // Here you can add event listeners on the element or target elements,
        // add or remove classes, attributes, dispatch custom events, etc.
        // this.fooTarget.addEventListener('click', this._fooBar)

        // le JS marche : le button "Filter" ne sert plus
        // sans JS, ce code ne tourne pas -> button reste visbile
        // this.element = le formulaire relié par data-controller="filtres"
        const bouton = this.element.querySelector('button[type="submit"]');
        //hidden = attribut HTML ; 
        bouton.hidden = true;

    }
    filter(event) {
        // 1. au "change" : lire les 5 champs du form (name => valeur)
        //console.log(Object.fromEntries(donnees));
        const donnees = new FormData(this.element);

        // 2. les écrire comme dans une URL : regime=&theme=2 ...
        //console.log(parametres.toString());
        const parametres = new URLSearchParams(donnees);

        // 3. adresse complete : propriété action de l'objet form (en local => "http://localhost:8000/menus") + ? + params )
        // /!\ différent de l'attribut de l'élément form du htlm (action="/menus")
        // ligne if (url === this.derniereUrl) marche parce que les deux URL sont fabriquées de la même façon, avec la props
        const url = this.element.action + '?' + parametres.toString();

        // deux appels de filter() avec la touche "entrée" (change puis submit) : même URL => pas de 2e demande
        // console.log('même url :  rien à faire');
        if (url === this.derniereUrl) {
            return;
        }
        // console.log('nouvelle url : ' + url)
        this.derniereUrl = url;

        // demander au serveur les cartes pour ces filtres
        // X-Requested-With : MenuController le teste avec isXmlHttpRequest() -> renvoie seulement _cartes.html.twig
        // XMLHttpRequest = texte attendu par symfo dans l'en tête
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(reponse => reponse.text()) // reponse ) la réponse ENTIERE ; .text() lit seulement son CORPS
            .then(html => {
                // la grille est hots du form (this.element) => on cherche dans toute la page ("document." au moment du filtre)
                const cards = document.getElementById('liste-menus');
                // SECURITE : innerHTML lit le texte comme du HTML -> seulement du HTML fabriqué par MON serveur 
                // (_cartes.html.twig, données échappées par twig : /!\ jamais de "raw" dans ce fichier )
                cards.innerHTML = html;
                const nombre = cards.querySelectorAll('.card').length;
                document.getElementById('resultat-filtres').textContent = "Menus trouvés : " + nombre;

            }) // html = le corps, en texte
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
