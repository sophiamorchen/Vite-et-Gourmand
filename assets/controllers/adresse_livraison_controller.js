import { Controller } from '@hotwired/stimulus';

/*
* The following line makes this controller "lazy": it won't be downloaded until needed
* See https://symfony.com/bundles/StimulusBundle/current/index.html#lazy-stimulus-controllers
*/

/* stimulusFetch: 'lazy' */
export default class extends Controller {
    // appelé à l'ouverture de la page
    connect() {
        this.afficher();
    }

    // appelé à chaque "change" dans le form (voir data-action dans le template)
    afficher() {
        // this.element = le form. FormData lit tous les champs
        const donnees = new FormData(this.element);

        // à gauche : nom attendu par prix(); à droite : name du champ ds le html
        const params = new URLSearchParams({
            adresse: donnees.get('modifier_commande[adresseLivraison]'),
            codePostal: donnees.get('modifier_commande[codePostal]'),
            ville: donnees.get('modifier_commande[villeLivraison]'),
            nbPersonnes: donnees.get('modifier_commande[nbPersonnes]'),
        });

        // dataset.url = attribut data-url du form, écrit par twig avec path()
        fetch(this.element.dataset.url + '?' + params.toString())
            .then(reponse => reponse.text())
            .then(html => {
                // innerHtml : OK car le HTML vient du serveur + twig échappe les données
                document.getElementById('recap-adresse').innerHTML = html;
            })
    }
}