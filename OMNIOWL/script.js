// Fonction pour changer la couleur du carré
function changeColor() {
	const colors = ["#ff0000", "#00ff00", "#0000ff", "#ffff00", "#ff00ff"];
	const colorBox = document.getElementById("colorBox");
	const currentColor = colorBox.style.backgroundColor;
	const randomColor = colors[Math.floor(Math.random() * colors.length)];
	colorBox.style.backgroundColor = randomColor;
}

// Gestion de la liste de tâches
function addTodo() {
	const input = document.getElementById("todoInput");
	const text = input.value.trim();

	if (text !== "") {
		const list = document.getElementById("todoList");
		const li = document.createElement("li");
		li.className = "todo-item";

		li.innerHTML = `
            <span>${text}</span>
            <button onclick="this.parentElement.remove()">Supprimer</button>
        `;

		list.appendChild(li);
		input.value = "";
	}
}

// Gestion du compteur
let count = 0;
function incrementCounter() {
	count++;
	document.getElementById("counter").textContent = count;
}

// Ajout de l'événement pour la touche Enter dans l'input
document.getElementById("todoInput").addEventListener("keypress", function (e) {
	if (e.key === "Enter") {
		addTodo();
	}
});
