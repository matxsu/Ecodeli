# Exemple d'utilisation de JWT dans le frontend

Ce document fournit des exemples d'utilisation de l'authentification JWT dans un frontend JavaScript.

## 1. Configuration du client HTTP

Voici un exemple de configuration d'un client HTTP (Axios) qui gère automatiquement les tokens JWT:

```javascript
// auth.service.js
import axios from "axios";

const API_URL = "https://api.example.com";

// Créer une instance axios avec une configuration de base
const apiClient = axios.create({
	baseURL: API_URL,
	headers: {
		"Content-Type": "application/json"
	}
});

// Intercepteur pour ajouter le token JWT aux requêtes
apiClient.interceptors.request.use(
	(config) => {
		const token = localStorage.getItem("token");
		if (token) {
			config.headers["Authorization"] = `Bearer ${token}`;
		}
		return config;
	},
	(error) => Promise.reject(error)
);

// Intercepteur pour gérer l'expiration du token
apiClient.interceptors.response.use(
	(response) => response,
	async (error) => {
		const originalRequest = error.config;

		// Si le token est expiré (status 401) et que nous n'avons pas déjà essayé de rafraîchir
		if (error.response.status === 401 && !originalRequest._retry) {
			originalRequest._retry = true;

			try {
				// Appeler l'endpoint de rafraîchissement du token
				const response = await axios.post(
					`${API_URL}/api/auth/token/refresh`,
					{},
					{
						withCredentials: true // Important pour envoyer le cookie refresh_token
					}
				);

				const newToken = response.data.token;
				localStorage.setItem("token", newToken);

				// Réessayer la requête originale avec le nouveau token
				originalRequest.headers[
					"Authorization"
				] = `Bearer ${newToken}`;
				return axios(originalRequest);
			} catch (refreshError) {
				// Si le rafraîchissement échoue, déconnecter l'utilisateur
				localStorage.removeItem("token");
				window.location.href = "/login";
				return Promise.reject(refreshError);
			}
		}

		return Promise.reject(error);
	}
);

// Service d'authentification
const authService = {
	// Connexion utilisateur
	async login(email, password) {
		try {
			const response = await apiClient.post(
				"/api/auth/token",
				{ email, password }
			);
			if (response.data.token) {
				localStorage.setItem(
					"token",
					response.data.token
				);
			}
			return response.data;
		} catch (error) {
			throw error;
		}
	},

	// Inscription utilisateur
	async register(userData) {
		try {
			const response = await apiClient.post(
				"/api/auth/register",
				userData
			);
			if (response.data.token) {
				localStorage.setItem(
					"token",
					response.data.token
				);
			}
			return response.data;
		} catch (error) {
			throw error;
		}
	},

	// Récupérer les informations de l'utilisateur connecté
	async getCurrentUser() {
		try {
			const response = await apiClient.get("/api/auth/me");
			return response.data;
		} catch (error) {
			throw error;
		}
	},

	// Déconnexion
	logout() {
		localStorage.removeItem("token");
	},

	// Vérifier si l'utilisateur est connecté
	isAuthenticated() {
		return !!localStorage.getItem("token");
	}
};

export default authService;
export { apiClient };
```

## 2. Utilisation dans un composant React

```jsx
// LoginForm.jsx
import React, { useState } from "react";
import authService from "../services/auth.service";

const LoginForm = () => {
	const [email, setEmail] = useState("");
	const [password, setPassword] = useState("");
	const [error, setError] = useState("");
	const [loading, setLoading] = useState(false);

	const handleSubmit = async (e) => {
		e.preventDefault();
		setLoading(true);
		setError("");

		try {
			const userData = await authService.login(
				email,
				password
			);
			console.log("Connexion réussie:", userData);
			window.location.href = "/dashboard";
		} catch (err) {
			setError(
				err.response?.data?.message ||
					"Erreur de connexion"
			);
		} finally {
			setLoading(false);
		}
	};

	return (
		<form onSubmit={handleSubmit}>
			<h2>Connexion</h2>

			{error && <div className="error">{error}</div>}

			<div className="form-group">
				<label htmlFor="email">Email</label>
				<input
					type="email"
					id="email"
					value={email}
					onChange={(e) =>
						setEmail(e.target.value)
					}
					required
				/>
			</div>

			<div className="form-group">
				<label htmlFor="password">Mot de passe</label>
				<input
					type="password"
					id="password"
					value={password}
					onChange={(e) =>
						setPassword(e.target.value)
					}
					required
				/>
			</div>

			<button type="submit" disabled={loading}>
				{loading
					? "Connexion en cours..."
					: "Se connecter"}
			</button>
		</form>
	);
};

export default LoginForm;
```

## 3. Protection des routes dans React Router

```jsx
// PrivateRoute.jsx
import React from "react";
import { Navigate, Outlet } from "react-router-dom";
import authService from "../services/auth.service";

const PrivateRoute = () => {
	// Vérifier si l'utilisateur est authentifié
	if (!authService.isAuthenticated()) {
		// Rediriger vers la page de connexion si non authentifié
		return <Navigate to="/login" replace />;
	}

	// Sinon, afficher le composant protégé
	return <Outlet />;
};

export default PrivateRoute;
```

```jsx
// AppRouter.jsx
import React from "react";
import { BrowserRouter, Routes, Route } from "react-router-dom";
import PrivateRoute from "./PrivateRoute";
import LoginPage from "../pages/LoginPage";
import RegisterPage from "../pages/RegisterPage";
import DashboardPage from "../pages/DashboardPage";
import ProfilePage from "../pages/ProfilePage";

const AppRouter = () => {
	return (
		<BrowserRouter>
			<Routes>
				{/* Routes publiques */}
				<Route path="/login" element={<LoginPage />} />
				<Route
					path="/register"
					element={<RegisterPage />}
				/>

				{/* Routes protégées */}
				<Route element={<PrivateRoute />}>
					<Route
						path="/dashboard"
						element={<DashboardPage />}
					/>
					<Route
						path="/profile"
						element={<ProfilePage />}
					/>
				</Route>

				{/* Redirection par défaut */}
				<Route
					path="*"
					element={
						<Navigate to="/login" replace />
					}
				/>
			</Routes>
		</BrowserRouter>
	);
};

export default AppRouter;
```

## 4. Accès aux rôles de l'utilisateur

```jsx
// RoleBasedComponent.jsx
import React, { useEffect, useState } from "react";
import authService from "../services/auth.service";

const RoleBasedComponent = () => {
	const [user, setUser] = useState(null);
	const [loading, setLoading] = useState(true);

	useEffect(() => {
		const fetchUser = async () => {
			try {
				const userData =
					await authService.getCurrentUser();
				setUser(userData);
			} catch (error) {
				console.error(
					"Erreur lors de la récupération des données utilisateur:",
					error
				);
			} finally {
				setLoading(false);
			}
		};

		fetchUser();
	}, []);

	if (loading) {
		return <div>Chargement...</div>;
	}

	if (!user) {
		return <div>Utilisateur non connecté</div>;
	}

	return (
		<div>
			<h2>
				Bonjour, {user.nom} {user.prenom}
			</h2>

			{/* Contenu visible uniquement par les administrateurs */}
			{user.isAdmin && (
				<div className="admin-panel">
					<h3>Panneau d'administration</h3>
					<p>
						Ce contenu est visible
						uniquement par les
						administrateurs.
					</p>
				</div>
			)}

			{/* Contenu visible uniquement par les commerçants */}
			{user.isCommercant && (
				<div className="merchant-panel">
					<h3>Panneau commerçant</h3>
					<p>
						Ce contenu est visible
						uniquement par les commerçants.
					</p>
				</div>
			)}

			{/* Contenu visible uniquement par les livreurs */}
			{user.isLivreur && (
				<div className="delivery-panel">
					<h3>Panneau livreur</h3>
					<p>
						Ce contenu est visible
						uniquement par les livreurs.
					</p>
				</div>
			)}
		</div>
	);
};

export default RoleBasedComponent;
```

## 5. Déconnexion

```jsx
// LogoutButton.jsx
import React from "react";
import { useNavigate } from "react-router-dom";
import authService from "../services/auth.service";

const LogoutButton = () => {
	const navigate = useNavigate();

	const handleLogout = () => {
		authService.logout();
		navigate("/login");
	};

	return (
		<button onClick={handleLogout} className="logout-button">
			Déconnexion
		</button>
	);
};

export default LogoutButton;
```

Ces exemples devraient vous aider à intégrer l'authentification JWT dans votre frontend. Adaptez-les selon vos besoins spécifiques et le framework frontend que vous utilisez.
