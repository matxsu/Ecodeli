/**
 * Démonstration du système de console et notifications
 */
document.addEventListener("DOMContentLoaded", function () {
	// Assurez-vous que le système est chargé
	if (!window.EcoDeliConsole || !window.EcoDeliNotifications) {
		console.error(
			"Le système de console/notifications n'est pas chargé correctement."
		);
		return;
	}

	// Référence aux objets pour plus de facilité
	const Console = window.EcoDeliConsole;
	const Notif = window.EcoDeliNotifications;

	// Ajouter un bouton pour afficher la console
	const showConsoleBtn = document.createElement("button");
	showConsoleBtn.textContent = "Afficher la console";
	showConsoleBtn.style.position = "fixed";
	showConsoleBtn.style.bottom = "20px";
	showConsoleBtn.style.right = "20px";
	showConsoleBtn.style.zIndex = "9999";
	showConsoleBtn.style.padding = "10px 15px";
	showConsoleBtn.style.backgroundColor = "#4b0082";
	showConsoleBtn.style.color = "white";
	showConsoleBtn.style.border = "none";
	showConsoleBtn.style.borderRadius = "5px";
	showConsoleBtn.style.cursor = "pointer";
	document.body.appendChild(showConsoleBtn);

	showConsoleBtn.addEventListener("click", function () {
		Console.toggle();
		Console.info("Console toggled via button");
	});

	// Démonstration des fonctionnalités
	Console.info("Démonstration du système de logging");

	// DEMO 1: Différents types de logs
	setTimeout(() => {
		Console.info("Ceci est un message d'information");
		Console.success("Opération réussie !");
		Console.warning(
			"Attention, cette action pourrait causer des problèmes"
		);
		Console.error("Une erreur est survenue", {
			code: 404,
			message: "Page non trouvée"
		});
	}, 1000);

	// DEMO 2: Notifications basiques
	setTimeout(() => {
		Console.info("Démonstration des notifications");
		Notif.info("Bienvenue sur la démo du système de notifications");
	}, 2000);

	// DEMO 3: Notification de chargement qui se transforme en succès
	setTimeout(() => {
		Console.info("Simulation d'une opération de chargement");
		const loadingId = Notif.loading(
			"Chargement des données utilisateur..."
		);

		// Simuler un délai de chargement
		setTimeout(() => {
			Console.success(
				"Données utilisateur chargées avec succès"
			);
			Notif.update(
				loadingId,
				"Données utilisateur chargées avec succès",
				"success"
			);
		}, 3000);
	}, 4000);

	// DEMO 4: Simulation d'une erreur
	setTimeout(() => {
		Console.info("Simulation d'une erreur de chargement");
		const loadingId = Notif.loading(
			"Envoi des données au serveur..."
		);

		// Simuler un délai puis une erreur
		setTimeout(() => {
			Console.error("Erreur lors de l'envoi des données", {
				status: 500,
				error: "Internal Server Error"
			});
			Notif.update(
				loadingId,
				"Erreur lors de l'envoi des données (Code: 500)",
				"error"
			);
		}, 2000);
	}, 8000);

	// DEMO 5: Traçage d'opérations complexes
	setTimeout(() => {
		Console.info("Démonstration de traçage d'opérations");

		// Simuler une séquence d'opérations
		Console.info("Début de la séquence d'opérations");

		setTimeout(() => {
			Console.info("Vérification des droits d'accès");

			setTimeout(() => {
				Console.success("Droits d'accès vérifiés");
				Console.info(
					"Récupération des données utilisateur"
				);

				setTimeout(() => {
					Console.success(
						"Données utilisateur récupérées"
					);
					Console.info("Mise à jour du profil");

					const loadingId = Notif.loading(
						"Mise à jour du profil en cours..."
					);

					setTimeout(() => {
						Console.success(
							"Profil mis à jour avec succès"
						);
						Notif.update(
							loadingId,
							"Votre profil a été mis à jour avec succès",
							"success"
						);

						Console.info(
							"Fin de la séquence d'opérations"
						);
					}, 1500);
				}, 1000);
			}, 1000);
		}, 1000);
	}, 15000);
});
