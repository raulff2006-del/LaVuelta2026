
class Menu {
    constructor() {
        this.boton = document.querySelector("header > button");
        this.menu = document.querySelector("header nav");

        this.boton.addEventListener("click", () => {
            this.desplegar();
        });
    }

    desplegar() {
        const menu = document.querySelector("header nav");

        menu.classList.toggle("abierto");

        if (menu.classList.contains("abierto")) {
            this.boton.textContent = "x";
            this.boton.setAttribute("aria-expanded", "true");
        } else {
            this.boton.textContent = "☰";
            this.boton.setAttribute("aria-expanded", "false");
        }
    }
}

const menu = new Menu();
