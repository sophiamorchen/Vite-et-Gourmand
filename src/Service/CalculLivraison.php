<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

//Erreurs : getGeoInfos() et calculerDistance() peuvent lancer une exception du client HTTP :
// ex: IGN qui ne répond pas, code d'erreur(IGN en maintenance), réponse illisible(toArray reçoit une page html)
// Pas attrappées ici -> page Commande les attrape avec try/catch (ExceptionInterface $e)
// doc : https://symfony.com/doc/7.4/http_client.html#handling-exceptions



class CalculLivraison
{
    // Le client HTTP donné par Symfo (autowiring d'après le type)
    // doc : https://symfony.com/doc/7.4/http_client.html#basic-usage
    public function __construct(
        private HttpClientInterface $client,
    ) {}


    // Geocodage : envoie une adresse à l'API de l'IGN et renvoie le 1er résultat entier
    // coordonnées, citycode, label...)
    // même requête que culr -G (get) ".../geocodage/search..."
    public function getGeoInfos(string $adresseCommande): ?array
    {
        $response = $this->client->request('GET', 'https://data.geopf.fr/geocodage/search', [
            // 'query' ajoute ?q=...&limit=1 à l'adresse et encode les espaces et les accents
            // doc : https://symfony.com/doc/7.4/http_client.html#query-string-parameters
            'query' => [
                'q' => $adresseCommande,
                'limit' => 1,
            ],
        ]);
        // toArray() = la rép JSON devient un tableau php
        $donnees = $response->toArray();

        // si features vide = l'IGN ne trouve pas l'adresse -> on retourne : null
        // alors page commande teste null => affiche adresse introuvable
        if (empty($donnees['features'])) {
            return null;
        }
        // features -> 1er résultat (0) : on le renvoie en entier
        return $donnees['features'][0];
    }


    public function calculerDistance(array $longLatAdresse): float
    {
        $response = $this->client->request(
            'GET',
            'https://data.geopf.fr/navigation/itineraire',
            [
                'query' => [
                    'resource' => 'bdtopo-osrm', // moteur OSRM conseillé par la doc IGN
                    'start' => '-0.574745,44.842395', // départ place de la comédie (siege de Vite & Gourmand)
                    'end' => $longLatAdresse[0] . ',' . $longLatAdresse[1], // arrivée : "longitude,latitude"
                    'profile' => 'car', // en voiture
                    'distanceUnit' => 'kilometer', // unité de distance (m ou km)
                    'getSteps' => 'false', // pas de détail des étapes
                    // 'geometryFormat' => 'polyline',
                ],
            ]
        );
        $donnees = $response->toArray();

        return $donnees['distance'];
    }

    // prix de la livraison : gratuit dans bordeaux
    // sinon 5€ + 0.59 par km parcourus
    public function calculerPrixLivraison(array $geoInfos): float
    {
        if ($geoInfos['properties']['citycode'] === '33063') {
            return 0.0;
        }

        $distance = $this->calculerDistance($geoInfos['geometry']['coordinates']);

        // * 2 => A/R
        $prix = 5 + 0.59 * $distance * 2;

        return round($prix, 2);
    }
}
