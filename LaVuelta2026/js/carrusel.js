
class Carrusel {

    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
    }

    getFotografias() {

        var flickrAPI = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";

        $.getJSON(flickrAPI, {
            tags: this.busqueda,
            tagmode: "any",
            format: "json"
        })
        .done(function(data) {
            this.procesarJSONFotografias(data);
            this.mostrarFotografias();
        }.bind(this))
        .fail(function() {
            this.mostrarError();
        }.bind(this));

    }

    procesarJSONFotografias(data) {

        this.fotografias = [];

        $.each(data.items, function(i, item) {

            if (i < 5) {

                this.fotografias.push({
                    titulo: item.title,
                    url: item.media.m.replace("_m.jpg", "_z.jpg")
                });

            }

        }.bind(this));

        this.maximo = this.fotografias.length - 1;

    }

    mostrarFotografias() {

        if (this.fotografias.length === 0) {
            this.mostrarError();
            return;
        }

        var articulo = $("<article>");

        var titulo = $("<h2>")
            .text("Instantáneas de LaVuelta");

        this.imagen = $("<img>")
            .attr("src", this.fotografias[this.actual].url)
            .attr("alt", "Fotografía de La Vuelta Ciclista a España 2026");

        articulo.append(titulo);
        articulo.append(this.imagen);

        $("#carrusel").append(articulo);

        setInterval(this.cambiarFotografia.bind(this), 3000);

    }

    cambiarFotografia() {

        this.actual++;

        if (this.actual > this.maximo) {
            this.actual = 0;
        }

        this.imagen.attr("src", this.fotografias[this.actual].url);

    }

    mostrarError() {

        var articulo = $("<article>");

        articulo.append($("<h2>").text("Instantáneas de LaVuelta"));
        articulo.append($("<p>").text("No se han podido obtener las fotografías."));

        $("#carrusel").append(articulo);

    }

}
