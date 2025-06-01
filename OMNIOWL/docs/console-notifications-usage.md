# Guide d'utilisation du système de Console et Notifications

Ce guide explique comment utiliser le système de console JavaScript et notifications développé pour ECODELI.

## Intégration

Le système est déjà intégré dans le header principal. Si vous avez besoin de l'ajouter à une page spécifique qui n'inclut pas le header, utilisez :

```html
<script src="/assets/js/system.js"></script>
```

## Console JavaScript

La console JavaScript personnalisée permet de tracer et d'afficher les actions réalisées par l'application.

### Caractéristiques

- Console visuelle intégrée à la page
- Catégorisation des messages (info, success, warning, error)
- Possibilité d'afficher des objets JSON structurés
- Raccourci clavier (Ctrl + `) pour afficher/masquer la console
- Conservation d'un historique des actions (limité à 100 entrées)

### Utilisation de base

```javascript
// Enregistrer un message d'information
EcoDeliConsole.info("Action en cours");

// Enregistrer un succès
EcoDeliConsole.success("Opération réussie");

// Enregistrer un avertissement
EcoDeliConsole.warning("Attention, cette action est réversible");

// Enregistrer une erreur (avec données structurées)
EcoDeliConsole.error("Échec de la requête", {
	status: 404,
	message: "Resource introuvable"
});

// Afficher la console
EcoDeliConsole.show();

// Masquer la console
EcoDeliConsole.hide();

// Basculer l'affichage de la console
EcoDeliConsole.toggle();

// Effacer le contenu de la console
EcoDeliConsole.clear();
```

## Système de Notifications

Le système de notifications permet d'afficher des messages temporaires en haut à droite de l'écran.

### Caractéristiques

- Différents types de notifications (loading, success, info, error)
- Apparition et disparition animées
- Auto-fermeture après 5 secondes (sauf pour les notifications de chargement)
- Possibilité de mettre à jour une notification existante
- File d'attente pour éviter de surcharger l'interface

### Utilisation de base

```javascript
// Afficher une notification de chargement
// Renvoie un ID unique qui peut être utilisé pour mettre à jour la notification
const loadingId = EcoDeliNotifications.loading("Chargement des données...");

// Afficher une notification de succès
EcoDeliNotifications.success("Profil mis à jour avec succès");

// Afficher une notification d'information
EcoDeliNotifications.info("Nouvelles fonctionnalités disponibles");

// Afficher une notification d'erreur
EcoDeliNotifications.error("Échec de l'enregistrement");

// Mettre à jour une notification existante (par exemple, transformer un loading en success)
EcoDeliNotifications.update(
	loadingId,
	"Données chargées avec succès",
	"success"
);

// Fermer manuellement une notification
EcoDeliNotifications.dismiss(loadingId);

// Effacer toutes les notifications
EcoDeliNotifications.clear();
```

## Cas d'utilisation

### 1. Formulaire d'envoi

```javascript
// Au clic sur le bouton d'envoi
document.getElementById("submitBtn").addEventListener("click", function () {
	// Enregistrer l'action dans la console
	EcoDeliConsole.info("Tentative d'envoi du formulaire");

	// Afficher une notification de chargement
	const loadingId = EcoDeliNotifications.loading("Envoi en cours...");

	// Simuler une requête AJAX
	fetch("/api/submit", {
		method: "POST",
		body: new FormData(document.getElementById("myForm"))
	})
		.then((response) => {
			if (!response.ok) {
				throw new Error(
					"Erreur serveur: " + response.status
				);
			}
			return response.json();
		})
		.then((data) => {
			// Succès : enregistrer dans la console et mettre à jour la notification
			EcoDeliConsole.success(
				"Formulaire envoyé avec succès",
				data
			);
			EcoDeliNotifications.update(
				loadingId,
				"Formulaire envoyé avec succès",
				"success"
			);
		})
		.catch((error) => {
			// Erreur : enregistrer dans la console et mettre à jour la notification
			EcoDeliConsole.error("Échec de l'envoi du formulaire", {
				error: error.message
			});
			EcoDeliNotifications.update(
				loadingId,
				"Échec de l'envoi du formulaire",
				"error"
			);
		});
});
```

### 2. Changement de statut utilisateur

```javascript
function changeUserStatus(userId, newStatus) {
	// Tracer l'action
	EcoDeliConsole.info(
		`Changement de statut pour l'utilisateur #${userId}`,
		{ newStatus }
	);

	// Notification de chargement
	const notifId = EcoDeliNotifications.loading(
		"Mise à jour du statut..."
	);

	// Requête API
	fetch(`/api/users/${userId}/status`, {
		method: "PUT",
		headers: { "Content-Type": "application/json" },
		body: JSON.stringify({ status: newStatus })
	})
		.then((response) => response.json())
		.then((data) => {
			EcoDeliConsole.success("Statut mis à jour", data);
			EcoDeliNotifications.update(
				notifId,
				"Statut utilisateur mis à jour avec succès",
				"success"
			);
		})
		.catch((error) => {
			EcoDeliConsole.error(
				"Échec de la mise à jour du statut",
				{ error: error.message }
			);
			EcoDeliNotifications.update(
				notifId,
				"Échec de la mise à jour du statut",
				"error"
			);
		});
}
```

## Personnalisation

### Modification du temps d'affichage des notifications

Par défaut, les notifications disparaissent après 5 secondes. Vous pouvez modifier cette durée :

```javascript
EcoDeliNotifications.autoDisappearTime = 8000; // 8 secondes
```

### Modification du nombre maximum de notifications visibles

Par défaut, le système affiche un maximum de 3 notifications simultanément. Pour modifier :

```javascript
EcoDeliNotifications.maxVisible = 5; // Afficher jusqu'à 5 notifications
```

## Débogage

Pour tester le système, vous pouvez inclure le fichier de démonstration :

```html
<script src="/assets/js/demo-system.js"></script>
```

Ce fichier affiche un bouton permettant d'ouvrir la console et montre différents exemples d'utilisation.
