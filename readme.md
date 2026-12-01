# Flaveo – Popup

> Module PrestaShop pour afficher des popups programmables, ciblées par page.
> PrestaShop module to display scheduled popups, targeted by page.

![PrestaShop](https://img.shields.io/badge/PrestaShop-1.7.6%20→%209-df0067)
![PHP](https://img.shields.io/badge/PHP-7.1%2B-777bb4)
![Version](https://img.shields.io/badge/version-1.0.0-2ea44f)

**[🇫🇷 Français](#-français) · [🇬🇧 English](#-english)**

---

## 🇫🇷 Français

### Fonctionnalités

#### 1. Contenu
- **Titre**, **texte** (éditeur riche), **bouton** et **lien**, tous multilingues
- **Image** optionnelle (JPG, PNG, GIF, WebP)
- Au moins un titre, un texte ou une image est requis

#### 2. Disposition et apparence
- **Image à gauche, à droite, en haut ou en bas**
- Sur mobile, « gauche » et « droite » passent l'image en haut
- Largeur maximale (280 à 1600 px), couleurs du fond, du texte et du bouton

#### 3. Ciblage
- **Tout le site** ou **certaines pages** : accueil, catégories, produits, pages CMS, panier, recherche
- Pour les produits, catégories et CMS : liste d'**ID** optionnelle (vide = toutes)
- **Appareils** : tous, ordinateur ou mobile (≤ 767 px)
- Jamais affichée **pendant la commande** (tunnel et confirmation)

#### 4. Déclenchement et fréquence
- **Dates** de début et de fin optionnelles, état visible dans la liste (En cours / Programmée / Expirée / Désactivée)
- **Déclencheur** : après un délai (s), après un défilement (% de la page), ou à l'intention de sortie (sur mobile : après 15 s)
- Après fermeture (croix, clic hors de la popup, touche Échap) ou clic sur le lien : masquée pendant **N jours** (`0` = jusqu'à la fermeture du navigateur)
- **Modifier une popup la réaffiche à tout le monde**

> ℹ **Une seule popup par page** : la première éligible dans l'ordre de la liste (réordonnable par glisser-déposer).
> Elle attend aussi qu'aucune autre fenêtre (modale panier…) ne soit ouverte.

> 💡 **Dupliquer** crée une copie **désactivée**, avec sa propre copie de l'image.

### Intégration au thème

Le module se greffe sur `displayBeforeBodyClosingTag`, ou ailleurs via :

```smarty
{widget name='flaveo_popup'}
```

Événement JS `flaveo/popup` sur `document` :

```js
document.addEventListener('flaveo/popup', function (e) {
    // e.detail = { id: 'flaveo-popup-3', status: 'open' | 'close' | 'click' }
});
```

Classes CSS : `.flaveo-popup`, `.flaveo-popup--left|right|top|bottom`, `.flaveo-popup__media`, `.flaveo-popup__body`, `.flaveo-popup__title`, `.flaveo-popup__button`, `.flaveo-popup__close`.
Variables : `--fpp-width`, `--fpp-bg`, `--fpp-color`, `--fpp-btn-bg`, `--fpp-btn-color`, `--fpp-radius`.

### Ce que fait le module

- Tables `ps_flaveo_popup` et `ps_flaveo_popup_lang`
- Dossier d'images `/img/flaveo_popup/`
- Onglet **Apparence > Popups**
- Cookie de fermeture `flaveo_pp_{id}_{clé}`, clé régénérée à chaque enregistrement

### Compatibilité

- PrestaShop **1.7.6 à 9.x**, PHP **7.1+**
- Multiboutique : **non géré**

### ⚠ Avertissement

**La désinstallation supprime définitivement toutes les popups et leurs images.**

---

## 🇬🇧 English

- **Content**: multilingual title, rich text, button and link; optional image.
- **Layout**: image left, right, top or bottom (side layouts stack on mobile); max width and colors.
- **Targeting**: whole site or selected page types (home, categories, products, CMS, cart, search), optional ID lists, device filter. Never shown during checkout.
- **Trigger**: delay, scroll depth or exit intent (15 s fallback on touch devices); optional start / end dates.
- **Frequency**: hidden for N days after closing or clicking (`0` = browser session); editing a popup shows it again to everyone.
- **One popup per page**: the first eligible one in list order.

Hooks on `displayBeforeBodyClosingTag`, or `{widget name='flaveo_popup'}`. JS event: `flaveo/popup`. The back-office is in French.

---

## Structure

```
flaveo_popup/
├── flaveo_popup.php                           # Module principal (install, hook, widget, ciblage)
├── classes/FlaveoPopupItem.php                # Modèle popup
├── controllers/admin/AdminFlaveoPopupController.php  # Liste & formulaire BO, upload image
├── views/
│   ├── templates/hook/popup.tpl               # Rendu front (<dialog>)
│   ├── css/front.css                          # Dispositions & responsive
│   └── js/
│       ├── front.js                           # Déclencheurs, fermeture, cookie
│       └── admin.js                           # Affichage conditionnel du formulaire
└── logo.png
```

## Auteur / Author

**Loris Pinna** — [lorispinna.com](https://lorispinna.com)
