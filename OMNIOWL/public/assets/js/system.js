/**
 * ECODELI System - Console & Notifications
 */

// Prevent multiple declaration
if (
	typeof window.EcoDeliConsole === "undefined" &&
	typeof window.EcoDeliNotifications === "undefined"
) {
	// Console system
	const EcoDeliConsole = {
		container: null,
		isVisible: false,
		logs: [],
		maxLogs: 100,

		init() {
			// Create console container if not exists
			if (!this.container) {
				this.container = document.createElement("div");
				this.container.id = "ecodeli-console";
				this.container.innerHTML = `
                <div class="console-header">
                    <h3>EcoDeli Console</h3>
                    <div class="console-actions">
                        <button id="console-clear">Clear</button>
                        <button id="console-toggle">Hide</button>
                    </div>
                </div>
                <div class="console-body"></div>
            `;
				document.body.appendChild(this.container);

				// Set up event listeners
				document.getElementById(
					"console-clear"
				).addEventListener("click", () => this.clear());
				document.getElementById(
					"console-toggle"
				).addEventListener("click", () =>
					this.toggle()
				);

				// Set initial styling
				this.applyStyles();
			}

			// Log initialization
			this.log("Console initialized", "info");
			console.log("EcoDeli Console initialized");

			return this;
		},

		applyStyles() {
			const style = document.createElement("style");
			style.textContent = `
            #ecodeli-console {
                position: fixed;
                bottom: 0;
                left: 0;
                width: 100%;
                max-height: 300px;
                background: rgba(0, 0, 0, 0.8);
                color: #fff;
                font-family: monospace;
                font-size: 14px;
                z-index: 10000;
                transition: transform 0.3s ease;
                display: flex;
                flex-direction: column;
            }
            
            #ecodeli-console.hidden {
                transform: translateY(100%);
            }
            
            .console-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 5px 10px;
                background: #4b0082;
                border-top: 1px solid #666;
            }
            
            .console-header h3 {
                margin: 0;
                font-size: 16px;
            }
            
            .console-actions button {
                background: #333;
                color: #fff;
                border: none;
                padding: 3px 8px;
                margin-left: 5px;
                cursor: pointer;
                border-radius: 3px;
            }
            
            .console-body {
                overflow-y: auto;
                max-height: 250px;
                padding: 10px;
            }
            
            .console-entry {
                margin: 3px 0;
                padding: 3px 5px;
                border-left: 3px solid #444;
            }
            
            .console-entry.info {
                border-color: #3498db;
            }
            
            .console-entry.success {
                border-color: #2ecc71;
            }
            
            .console-entry.warning {
                border-color: #f39c12;
            }
            
            .console-entry.error {
                border-color: #e74c3c;
            }
            
            .log-timestamp {
                color: #aaa;
                margin-right: 5px;
            }
            
            .log-type {
                font-weight: bold;
                margin-right: 5px;
            }
            
            .log-type.info {
                color: #3498db;
            }
            
            .log-type.success {
                color: #2ecc71;
            }
            
            .log-type.warning {
                color: #f39c12;
            }
            
            .log-type.error {
                color: #e74c3c;
            }
        `;
			document.head.appendChild(style);
		},

		log(message, type = "info", data = null) {
			const timestamp = new Date().toLocaleTimeString();
			const entry = {
				timestamp,
				type,
				message,
				data
			};

			// Add to logs array
			this.logs.push(entry);

			// Trim logs if exceeding max
			if (this.logs.length > this.maxLogs) {
				this.logs.shift();
			}

			// Display in console container
			this.renderLog(entry);

			// Also log to browser console
			console.log(
				`[EcoDeli ${type.toUpperCase()}]`,
				message,
				data || ""
			);

			return this;
		},

		info(message, data = null) {
			return this.log(message, "info", data);
		},

		success(message, data = null) {
			return this.log(message, "success", data);
		},

		warning(message, data = null) {
			return this.log(message, "warning", data);
		},

		error(message, data = null) {
			return this.log(message, "error", data);

			// Automatically show notification for errors
			EcoDeliNotifications.error(message);
		},

		renderLog(entry) {
			if (!this.container) return;

			const consoleBody =
				this.container.querySelector(".console-body");
			const logEl = document.createElement("div");
			logEl.className = `console-entry ${entry.type}`;

			logEl.innerHTML = `
            <span class="log-timestamp">[${entry.timestamp}]</span>
            <span class="log-type ${
			entry.type
		}">${entry.type.toUpperCase()}</span>
            <span class="log-message">${entry.message}</span>
            ${
			entry.data
				? `<pre>${JSON.stringify(
						entry.data,
						null,
						2
				  )}</pre>`
				: ""
		}
        `;

			consoleBody.appendChild(logEl);
			consoleBody.scrollTop = consoleBody.scrollHeight;
		},

		clear() {
			this.logs = [];
			if (this.container) {
				this.container.querySelector(
					".console-body"
				).innerHTML = "";
			}
			this.log("Console cleared", "info");
			return this;
		},

		toggle() {
			this.isVisible = !this.isVisible;
			this.container.classList.toggle(
				"hidden",
				!this.isVisible
			);

			const toggleBtn =
				document.getElementById("console-toggle");
			if (toggleBtn) {
				toggleBtn.textContent = this.isVisible
					? "Hide"
					: "Show";
			}

			return this;
		},

		show() {
			this.isVisible = true;
			this.container.classList.remove("hidden");
			return this;
		},

		hide() {
			this.isVisible = false;
			this.container.classList.add("hidden");
			return this;
		}
	};

	// Notification system
	const EcoDeliNotifications = {
		container: null,
		queue: [],
		maxVisible: 3,
		visibleCount: 0,
		autoDisappearTime: 5000, // 5 seconds

		init() {
			if (!this.container) {
				this.container = document.createElement("div");
				this.container.id = "ecodeli-notifications";
				document.body.appendChild(this.container);

				this.applyStyles();
			}

			EcoDeliConsole.info("Notification system initialized");
			return this;
		},

		applyStyles() {
			const style = document.createElement("style");
			style.textContent = `
            #ecodeli-notifications {
                position: fixed;
                top: 20px;
                right: 20px;
                width: 300px;
                z-index: 10001;
            }
            
            .ecodeli-notification {
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                margin-bottom: 10px;
                padding: 15px;
                display: flex;
                align-items: flex-start;
                transform: translateX(120%);
                opacity: 0;
                transition: transform 0.3s ease, opacity 0.3s ease;
            }
            
            .ecodeli-notification.visible {
                transform: translateX(0);
                opacity: 1;
            }
            
            .notification-icon {
                font-size: 20px;
                margin-right: 12px;
                flex-shrink: 0;
            }
            
            .notification-content {
                flex-grow: 1;
            }
            
            .notification-title {
                font-weight: bold;
                margin-bottom: 5px;
                font-size: 14px;
            }
            
            .notification-message {
                font-size: 13px;
                color: #333;
            }
            
            .notification-close {
                background: none;
                border: none;
                font-size: 16px;
                cursor: pointer;
                color: #999;
                padding: 0;
                margin-left: 10px;
                flex-shrink: 0;
            }
            
            /* Types */
            .ecodeli-notification.loading {
                border-left: 4px solid #3498db;
            }
            
            .ecodeli-notification.success {
                border-left: 4px solid #2ecc71;
            }
            
            .ecodeli-notification.error {
                border-left: 4px solid #e74c3c;
            }
            
            .ecodeli-notification.info {
                border-left: 4px solid #f39c12;
            }
            
            /* Icons */
            .notification-icon.loading::before {
                content: '🔄';
            }
            
            .notification-icon.success::before {
                content: '✅';
            }
            
            .notification-icon.error::before {
                content: '❌';
            }
            
            .notification-icon.info::before {
                content: 'ℹ️';
            }
            
            /* Loading animation */
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            
            .notification-icon.loading {
                animation: spin 1.5s linear infinite;
                display: inline-block;
            }
        `;
			document.head.appendChild(style);
		},

		show(message, type = "info", title = null) {
			// Add to queue
			const notification = {
				id: Date.now() + Math.random(),
				message,
				type,
				title: title || this.getDefaultTitle(type)
			};

			this.queue.push(notification);
			this.processQueue();

			// Log to console
			EcoDeliConsole.log(`Notification: ${message}`, type);

			return notification.id;
		},

		getDefaultTitle(type) {
			switch (type) {
				case "loading":
					return "Chargement en cours...";
				case "success":
					return "Succès";
				case "error":
					return "Erreur";
				case "info":
					return "Information";
				default:
					return "Notification";
			}
		},

		processQueue() {
			if (
				this.queue.length === 0 ||
				this.visibleCount >= this.maxVisible
			)
				return;

			const notification = this.queue.shift();
			this.visibleCount++;

			const notifEl = document.createElement("div");
			notifEl.className = `ecodeli-notification ${notification.type}`;
			notifEl.dataset.id = notification.id;

			notifEl.innerHTML = `
            <div class="notification-icon ${notification.type}"></div>
            <div class="notification-content">
                <div class="notification-title">${notification.title}</div>
                <div class="notification-message">${notification.message}</div>
            </div>
            <button class="notification-close">×</button>
        `;

			this.container.appendChild(notifEl);

			// Add close event
			notifEl.querySelector(
				".notification-close"
			).addEventListener("click", () => {
				this.dismiss(notification.id);
			});

			// Show with animation (need to wait a tick for the DOM to update)
			setTimeout(() => {
				notifEl.classList.add("visible");
			}, 10);

			// Auto-dismiss after timeout (except loading)
			if (notification.type !== "loading") {
				setTimeout(() => {
					this.dismiss(notification.id);
				}, this.autoDisappearTime);
			}

			// Process next in queue
			this.processQueue();

			return this;
		},

		dismiss(id) {
			const notifEl = this.container.querySelector(
				`.ecodeli-notification[data-id="${id}"]`
			);
			if (!notifEl) return this;

			notifEl.classList.remove("visible");

			// Remove after animation
			setTimeout(() => {
				if (notifEl.parentNode) {
					notifEl.parentNode.removeChild(notifEl);
					this.visibleCount--;
					this.processQueue();
				}
			}, 300);

			return this;
		},

		update(id, message, type = null) {
			const notifEl = this.container.querySelector(
				`.ecodeli-notification[data-id="${id}"]`
			);
			if (!notifEl) return this;

			notifEl.querySelector(
				".notification-message"
			).textContent = message;

			if (type) {
				// Update type and icon
				const oldType = notifEl.className.match(
					/ecodeli-notification\s+(\w+)/
				)[1];
				notifEl.classList.remove(oldType);
				notifEl.classList.add(type);

				const iconEl =
					notifEl.querySelector(
						".notification-icon"
					);
				iconEl.classList.remove(oldType);
				iconEl.classList.add(type);

				// Update title if it was the default
				const titleEl = notifEl.querySelector(
					".notification-title"
				);
				if (
					titleEl.textContent ===
					this.getDefaultTitle(oldType)
				) {
					titleEl.textContent =
						this.getDefaultTitle(type);
				}

				// Auto-dismiss if changed to success/error
				if (type !== "loading") {
					setTimeout(() => {
						this.dismiss(id);
					}, this.autoDisappearTime);
				}
			}

			return this;
		},

		loading(message, title = null) {
			return this.show(message, "loading", title);
		},

		success(message, title = null) {
			return this.show(message, "success", title);
		},

		error(message, title = null) {
			return this.show(message, "error", title);
		},

		info(message, title = null) {
			return this.show(message, "info", title);
		},

		clear() {
			this.container.innerHTML = "";
			this.visibleCount = 0;
			this.queue = [];
			return this;
		}
	};

	// Initialize both systems
	document.addEventListener("DOMContentLoaded", function () {
		// Check if already initialized
		if (
			!window.EcoDeliConsole ||
			!window.EcoDeliConsole.container
		) {
			// Initialize console (hidden by default)
			EcoDeliConsole.init().hide();
		}

		if (
			!window.EcoDeliNotifications ||
			!window.EcoDeliNotifications.container
		) {
			// Initialize notifications
			EcoDeliNotifications.init();
		}

		// Add keyboard shortcut to toggle console (Ctrl+`)
		document.addEventListener("keydown", function (e) {
			if (e.ctrlKey && e.key === "`") {
				EcoDeliConsole.toggle();
				e.preventDefault();
			}
		});

		// Log page load
		EcoDeliConsole.success("Page chargée avec succès");
	});

	// Export for global use
	window.EcoDeliConsole = EcoDeliConsole;
	window.EcoDeliNotifications = EcoDeliNotifications;

	// End of prevention block
} else {
	console.log("EcoDeli System already loaded, skipping initialization");
}
