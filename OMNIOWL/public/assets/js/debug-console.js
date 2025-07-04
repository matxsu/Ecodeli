/**
 * EcoDeli Debug Console
 * Console de débogage pour tester l'API et les fonctionnalités
 */

class EcoDeliDebugConsole {
  constructor() {
    this.apiBaseUrl = "http://192.168.1.212:727/api";
    this.isConsoleVisible = false;
    this.init();
  }

  init() {
    this.createConsoleUI();
    this.bindKeyboardShortcuts();
    this.addGlobalHelpers();
    console.log("🚚 EcoDeli Debug Console initialisée. Tapez Ctrl+Shift+D pour ouvrir la console.");
    console.log("📖 Utilisez window.ecoDebug pour accéder aux fonctions de débogage.");
  }

  createConsoleUI() {
    // Création de l'interface de la console
    const consoleHTML = `
            <div id="eco-debug-console" style="
                position: fixed;
                top: 10px;
                right: 10px;
                width: 400px;
                height: 500px;
                background: #1e1e1e;
                color: #ffffff;
                border: 1px solid #333;
                border-radius: 8px;
                z-index: 10000;
                display: none;
                flex-direction: column;
                font-family: 'Courier New', monospace;
                font-size: 12px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.5);
            ">
                <div style="
                    background: #2d2d2d;
                    padding: 10px;
                    border-radius: 8px 8px 0 0;
                    border-bottom: 1px solid #333;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                ">
                    <span>🚚 EcoDeli Debug Console</span>
                    <button id="eco-debug-close" style="
                        background: #ff5f56;
                        border: none;
                        color: white;
                        border-radius: 50%;
                        width: 16px;
                        height: 16px;
                        cursor: pointer;
                    ">×</button>
                </div>
                
                <div style="padding: 10px; flex: 1; overflow-y: auto;" id="eco-debug-output">
                    <div style="color: #4CAF50;">Console prête. Utilisez les commandes ci-dessous :</div>
                    <div style="color: #2196F3; margin-top: 5px;">
                                                 📋 Commandes disponibles :<br/>
                         • testAPI() - Test connexion API<br/>
                         • diagnoseAPI() - Diagnostic complet API<br/>
                         • testLogin(email, password) - Test login<br/>
                         • testUsers() - Liste des utilisateurs<br/>
                         • testAnnonces() - Liste des annonces<br/>
                         • showSession() - Affiche les données de session<br/>
                         • clearSession() - Vide la session<br/>
                         • help() - Aide détaillée
                    </div>
                </div>
                
                <div style="
                    padding: 10px;
                    border-top: 1px solid #333;
                    background: #2d2d2d;
                ">
                    <input type="text" id="eco-debug-input" placeholder="Entrez une commande..." style="
                        width: 100%;
                        background: #1e1e1e;
                        border: 1px solid #333;
                        color: white;
                        padding: 5px;
                        border-radius: 4px;
                        font-family: 'Courier New', monospace;
                    "/>
                </div>
            </div>
        `;

    document.body.insertAdjacentHTML("beforeend", consoleHTML);

    // Événements
    document.getElementById("eco-debug-close").onclick = () => this.hideConsole();
    document.getElementById("eco-debug-input").onkeypress = (e) => {
      if (e.key === "Enter") {
        this.executeCommand(e.target.value);
        e.target.value = "";
      }
    };
  }

  bindKeyboardShortcuts() {
    document.addEventListener("keydown", (e) => {
      // Ctrl+Shift+D pour ouvrir/fermer la console
      if (e.ctrlKey && e.shiftKey && e.key === "D") {
        e.preventDefault();
        this.toggleConsole();
      }
    });
  }

  toggleConsole() {
    this.isConsoleVisible ? this.hideConsole() : this.showConsole();
  }

  showConsole() {
    document.getElementById("eco-debug-console").style.display = "flex";
    this.isConsoleVisible = true;
    document.getElementById("eco-debug-input").focus();
  }

  hideConsole() {
    document.getElementById("eco-debug-console").style.display = "none";
    this.isConsoleVisible = false;
  }

  log(message, type = "info") {
    const output = document.getElementById("eco-debug-output");
    const colors = {
      info: "#ffffff",
      success: "#4CAF50",
      error: "#f44336",
      warning: "#ff9800",
      api: "#2196F3",
    };

    const timestamp = new Date().toLocaleTimeString();
    output.innerHTML += `<div style="color: ${colors[type]}; margin-top: 5px;">
            [${timestamp}] ${message}
        </div>`;
    output.scrollTop = output.scrollHeight;
  }

  executeCommand(command) {
    this.log(`> ${command}`, "info");

    try {
      // Utiliser eval pour exécuter la commande (attention: seulement en développement!)
      const result = eval(command);
      if (result instanceof Promise) {
        result
          .then((res) => this.log(`✅ ${JSON.stringify(res, null, 2)}`, "success"))
          .catch((err) => this.log(`❌ ${err.message}`, "error"));
      } else if (result !== undefined) {
        this.log(`✅ ${JSON.stringify(result, null, 2)}`, "success");
      }
    } catch (error) {
      this.log(`❌ Erreur: ${error.message}`, "error");
    }
  }

  addGlobalHelpers() {
    // Ajouter les fonctions de test à l'objet global
    window.ecoDebug = this;

    window.testAPI = async () => {
      this.log("🔍 Test de connexion à l'API...", "api");
      try {
        const response = await fetch(`${this.apiBaseUrl}/users`);
        const data = await response.json();
        this.log(`✅ API accessible: ${response.status}`, "success");
        return { status: response.status, data };
      } catch (error) {
        this.log(`❌ Erreur API: ${error.message}`, "error");
        return { error: error.message };
      }
    };

    window.testLogin = async (email, password) => {
      if (!email || !password) {
        this.log("❌ Email et mot de passe requis", "error");
        return;
      }

      this.log(`🔐 Test de connexion pour: ${email}`, "api");
      try {
        const response = await fetch(`${this.apiBaseUrl}/auth/login`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
          },
          body: JSON.stringify({
            email: email,
            password: password,
          }),
        });

        const data = await response.json();

        if (response.ok) {
          this.log(`✅ Connexion réussie!`, "success");
          this.log(`👤 Utilisateur: ${data.data?.user?.prenom} ${data.data?.user?.nom}`, "info");
          this.log(
            `🏷️ Types disponibles: ${JSON.stringify(data.data?.user?.available_types)}`,
            "info"
          );
        } else {
          this.log(`❌ Connexion échouée: ${data.message}`, "error");
        }

        return data;
      } catch (error) {
        this.log(`❌ Erreur lors de la connexion: ${error.message}`, "error");
        return { error: error.message };
      }
    };

    window.testUsers = async () => {
      this.log("👥 Récupération de la liste des utilisateurs...", "api");
      try {
        const response = await fetch(`${this.apiBaseUrl}/users`);
        const data = await response.json();
        this.log(`✅ ${data.length} utilisateurs trouvés`, "success");
        return data;
      } catch (error) {
        this.log(`❌ Erreur: ${error.message}`, "error");
        return { error: error.message };
      }
    };

    window.testAnnonces = async () => {
      this.log("📢 Récupération de la liste des annonces...", "api");
      try {
        const response = await fetch(`${this.apiBaseUrl}/annonces`);
        const data = await response.json();
        this.log(`✅ ${data.length} annonces trouvées`, "success");
        return data;
      } catch (error) {
        this.log(`❌ Erreur: ${error.message}`, "error");
        return { error: error.message };
      }
    };

    window.showSession = () => {
      this.log("🗃️ Données de session:", "info");

      // Session PHP (si disponible)
      if (window.sessionData) {
        this.log(`📊 Session PHP: ${JSON.stringify(window.sessionData, null, 2)}`, "info");
      }

      // SessionStorage
      const sessionKeys = Object.keys(sessionStorage);
      if (sessionKeys.length > 0) {
        sessionKeys.forEach((key) => {
          this.log(`🔑 ${key}: ${sessionStorage.getItem(key)}`, "info");
        });
      } else {
        this.log("📭 SessionStorage vide", "warning");
      }

      // LocalStorage
      const localKeys = Object.keys(localStorage);
      if (localKeys.length > 0) {
        this.log("💾 LocalStorage:", "info");
        localKeys.forEach((key) => {
          this.log(`🔑 ${key}: ${localStorage.getItem(key)}`, "info");
        });
      }

      return {
        sessionStorage: Object.fromEntries(Object.entries(sessionStorage)),
        localStorage: Object.fromEntries(Object.entries(localStorage)),
      };
    };

    window.clearSession = () => {
      sessionStorage.clear();
      localStorage.clear();
      this.log("🧹 Session et stockage local vidés", "success");
    };

    window.help = () => {
      const helpText = `
🚚 EcoDeli Debug Console - Guide d'utilisation

 📋 COMMANDES DISPONIBLES:
 • testAPI() - Test la connexion à l'API
 • diagnoseAPI() - Diagnostic complet de l'API (recommandé pour déboguer)
 • testLogin(email, password) - Test la connexion avec des identifiants
 • testUsers() - Récupère la liste des utilisateurs
 • testAnnonces() - Récupère la liste des annonces  
 • showSession() - Affiche toutes les données de session
 • clearSession() - Vide le sessionStorage et localStorage

🔧 EXEMPLES D'UTILISATION:
• testLogin('mr.elattar.hicham@gmail.com', 'azerty')
• testAPI()
• showSession()

⌨️ RACCOURCIS:
• Ctrl+Shift+D - Ouvrir/fermer la console
• Entrée - Exécuter la commande

🌐 API ENDPOINT: ${this.apiBaseUrl}

💡 CONSEILS:
• Toutes les commandes retournent des Promises
• Les résultats sont affichés dans la console
• Utilisez la console navigateur pour plus de détails
            `;
      this.log(helpText, "info");
    };

    window.setApiUrl = (url) => {
      this.apiBaseUrl = url;
      this.log(`🔗 URL API mise à jour: ${url}`, "success");
    };

    window.diagnoseAPI = async () => {
      this.log("🔍 Diagnostic complet de l'API...", "api");

      // Test 1: Ping du serveur
      try {
        this.log("📡 Test 1: Ping du serveur...", "info");
        const pingResponse = await fetch(this.apiBaseUrl.replace("/api", ""));
        this.log(`✅ Serveur accessible: ${pingResponse.status}`, "success");
      } catch (error) {
        this.log(`❌ Serveur inaccessible: ${error.message}`, "error");
        return;
      }

      // Test 2: Endpoint API racine
      try {
        this.log("🔌 Test 2: Endpoint API racine...", "info");
        const apiResponse = await fetch(this.apiBaseUrl);
        this.log(`✅ API accessible: ${apiResponse.status}`, "success");
      } catch (error) {
        this.log(`❌ API inaccessible: ${error.message}`, "error");
      }

      // Test 3: Endpoint auth/login avec GET (pour voir l'erreur Method Not Allowed)
      try {
        this.log("🔐 Test 3: Endpoint auth/login (GET)...", "info");
        const loginResponse = await fetch(`${this.apiBaseUrl}/auth/login`);
        this.log(
          `🔍 Réponse GET: ${loginResponse.status} - ${loginResponse.statusText}`,
          "warning"
        );
      } catch (error) {
        this.log(`❌ Erreur GET login: ${error.message}`, "error");
      }

      // Test 4: Endpoint auth/login avec POST vide
      try {
        this.log("📤 Test 4: POST vide sur auth/login...", "info");
        const postResponse = await fetch(`${this.apiBaseUrl}/auth/login`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({}),
        });
        const postData = await postResponse.json();
        this.log(
          `📋 Réponse POST vide: ${postResponse.status}`,
          postResponse.ok ? "success" : "warning"
        );
        this.log(`📋 Message: ${postData.message || "Aucun message"}`, "info");
      } catch (error) {
        this.log(`❌ Erreur POST vide: ${error.message}`, "error");
      }

      // Test 5: Liste des routes disponibles
      try {
        this.log("📋 Test 5: Routes disponibles...", "info");
        const routesEndpoints = ["/users", "/annonces", "/livraisons"];
        for (const endpoint of routesEndpoints) {
          try {
            const routeResponse = await fetch(`${this.apiBaseUrl}${endpoint}`);
            this.log(`✅ ${endpoint}: ${routeResponse.status}`, "success");
          } catch (err) {
            this.log(`❌ ${endpoint}: ${err.message}`, "error");
          }
        }
      } catch (error) {
        this.log(`❌ Erreur test routes: ${error.message}`, "error");
      }

      this.log("🎯 Diagnostic terminé!", "success");
    };

    window.testUserAPI = async (userId) => {
      if (!userId) userId = 1; // Ahmed par défaut
      this.log(`👤 Test API User ID: ${userId}`, "api");
      try {
        const response = await fetch(`${this.apiBaseUrl}/users/${userId}`);
        const data = await response.json();
        this.log(`✅ User API: ${response.status}`, response.ok ? "success" : "warning");

        if (data.status === "success" && data.data) {
          this.log(`📋 Données utilisateur:`, "info");
          this.log(`   Nom: ${data.data.prenom} ${data.data.nom}`, "info");
          this.log(`   Email: ${data.data.email}`, "info");
          this.log(`   Dashboards disponibles:`, "info");

          if (data.data.available_dashboards) {
            Object.entries(data.data.available_dashboards).forEach(([type, available]) => {
              this.log(
                `   • ${type}: ${available ? "✅" : "❌"}`,
                available ? "success" : "warning"
              );
            });
          }

          this.log(
            `   Types actifs: [${data.data.available_types?.join(", ") || "aucun"}]`,
            "info"
          );
        }

        return data;
      } catch (error) {
        this.log(`❌ Erreur User API: ${error.message}`, "error");
        return { error: error.message };
      }
    };

    window.testDashboardFlow = async () => {
      this.log("🎯 Test complet du flux dashboard", "api");

      try {
        // 1. Test login Ahmed
        this.log("1️⃣ Test login Ahmed...", "info");
        const loginResult = await testLogin("mr.elattar.hicham@gmail.com", "azerty");

        if (loginResult.status !== "success") {
          this.log("❌ Login échoué, arrêt du test", "error");
          return;
        }

        // 2. Test récupération données user via API
        this.log("2️⃣ Test récupération données utilisateur...", "info");
        const userResult = await testUserAPI(1);

        if (userResult.status !== "success") {
          this.log("❌ Récupération user échouée, arrêt du test", "error");
          return;
        }

        // 3. Simulation stockage sessionStorage
        this.log("3️⃣ Simulation stockage sessionStorage...", "info");
        sessionStorage.setItem("userData", JSON.stringify(userResult.data));
        this.log("✅ Données stockées dans sessionStorage", "success");

        // 4. Affichage données pour vérification
        this.log("4️⃣ Données finales pour dashboard:", "info");
        this.log(`Types disponibles: [${userResult.data.available_types?.join(", ")}]`, "success");

        this.log("🎉 Test complet terminé avec succès!", "success");
        return userResult.data;
      } catch (error) {
        this.log(`❌ Erreur test dashboard: ${error.message}`, "error");
        return { error: error.message };
      }
    };
  }
}

// Initialiser la console une seule fois
(function () {
  // Éviter la double initialisation
  if (window.ecoDeliDebugConsoleInitialized) {
    return;
  }
  window.ecoDeliDebugConsoleInitialized = true;

  function initConsole() {
    // Vérifier qu'elle n'existe pas déjà
    if (document.getElementById("eco-debug-console")) {
      return;
    }
    new EcoDeliDebugConsole();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initConsole);
  } else {
    initConsole();
  }
})();
