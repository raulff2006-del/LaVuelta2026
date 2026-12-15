class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiToken = "03enNdqeGB0t3JRzFuWjQbkbgWulLB1zmAz2zU4a"; 
        this.noticias = [];
    }

    buscar() {
        const parametros = new URLSearchParams({
            api_token: this.apiToken,
            search: this.busqueda,
            language: "es"
        });

        return fetch(this.url + "?" + parametros.toString())
            .then(function(respuesta) {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status);
                }
                return respuesta.json();
            });
    }

    procesarInformacion(json) {
        this.noticias = [];

        $.each(json.data, function(i, item) {
            this.noticias.push({
                titular: item.title,
                entradilla: item.description,
                enlace: item.url,
                fuente: item.source,
                fecha: item.published_at
            });
        }.bind(this));
    }

    mostrarNoticias() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Noticias"));

        if (this.noticias.length === 0) {
            seccion.append($("<p>").text("No se han encontrado noticias."));
        }

        $.each(this.noticias, function(i, noticia) {
            const articulo = $("<article>");

            articulo.append($("<h4>").text(noticia.titular));
            articulo.append($("<p>").text(noticia.entradilla));

            const enlace = $("<a>")
                .attr("href", noticia.enlace)
                .attr("target", "_blank")
                .attr("rel", "noopener noreferrer")
                .text("Leer en " + noticia.fuente);
            articulo.append($("<p>").append(enlace));

            seccion.append(articulo);
        });

        $("main").append(seccion);
    }

    mostrarError() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Noticias"));
        seccion.append($("<p>").text("No se han podido obtener las noticias."));
        $("main").append(seccion);
    }

    cargar() {
        this.buscar()
            .then(function(json) {
                this.procesarInformacion(json);
                this.mostrarNoticias();
            }.bind(this))
            .catch(function() {
                this.mostrarError();
            }.bind(this));
    }
}
