
class Buscador {

    constructor() {
        const lupa = document.querySelector("search label img");
        const entrada = document.querySelector('search input[type="search"]');

        lupa.addEventListener("click", this.buscar.bind(this));

        entrada.addEventListener("keypress", (evento) => {
            if (evento.key === "Enter") {
                evento.preventDefault();
                this.buscar();
            }
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];

        const texto = document.querySelector(
            'search input[type="search"]'
        ).value;

        if (texto.trim() !== "") {

            const regexp = new RegExp(texto, "gi");

            const arbol = document.createTreeWalker(
                document.querySelector("body"),
                NodeFilter.SHOW_TEXT
            );

            let nodo = arbol.nextNode();

            while (nodo) {

                regexp.lastIndex = 0;

                if (regexp.test(nodo.textContent)) {
                    resultados.push(nodo);
                }

                nodo = arbol.nextNode();
            }

            resultados.forEach(nodo => {

                const nuevoTexto = nodo.textContent.replaceAll(
                    regexp,
                    '<mark>$&</mark>'
                );

                nodo.parentElement.innerHTML = nuevoTexto;

            });
        }
    }

    limpiar_busqueda() {

        const marcas = document.querySelectorAll("mark");

        marcas.forEach(marca => {
            marca.replaceWith(
                document.createTextNode(marca.textContent)
            );
        });

        document.querySelector("body").normalize();
    }
}

const buscador = new Buscador();
