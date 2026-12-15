
class Ciudad {
    constructor(nombre, pais, gentilicio) {
        this.nombre = nombre;
        this.pais = pais;
        this.gentilicio = gentilicio;
        this.apiKey = "864cfdecee8a2c4bae0cc0afea9373bf";
        this.urlMeteo = "https://api.openweathermap.org/data/2.5/weather";
        this.xml = null;
        this.meteo = {};
    }

    rellenarAtributos() {
        this.poblacion = 233648;
        this.latitud = 37.1763;
        this.longitud = -3.5986;
        this.latSalida = 37.152306;
        this.lonSalida = -3.605111;
    }

    getCiudad() {
        return this.nombre;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria() {
        return `
            <ul>
                <li>Gentilicio: ${this.gentilicio}</li>
                <li>Población: ${this.poblacion} habitantes</li>
            </ul>`;
    }

    escribeCoordenadas() {
        const seccion = document.querySelector("main section");
        const parrafo = document.createElement("p");

        parrafo.textContent = `Coordenadas del centro de la ciudad: Latitud ${this.latitud}, Longitud ${this.longitud}`;

        seccion.appendChild(parrafo);
    }

    getMeteorologia() {
    

    $.ajax({
        url: this.urlMeteo
            + "?lat=" + this.latSalida
            + "&lon=" + this.lonSalida
            + "&mode=xml&units=metric&lang=es&APPID=" + this.apiKey,
        type: "GET",
        dataType: "xml",

        success: function(datos) {
            this.xml = datos;
            this.procesarXML();
            this.mostrarMeteorologia();
        }.bind(this),

        error: function(xhr) {
            console.log("Error:", xhr.status);
            console.log(xhr.responseText);
            this.mostrarError();
        }.bind(this)
    });
}

    procesarXML() {
        const xml = $(this.xml);

        const formatearHora = function(iso) {
            if (!iso) return "No disponible";

            const fecha = new Date(
                /Z$|[+-]\d{2}:\d{2}$/.test(iso) ? iso : iso + "Z"
            );

            return fecha.toLocaleTimeString("es-ES", {
                hour: "2-digit",
                minute: "2-digit"
            });
        };

        this.meteo = {
            temperatura: xml.find("temperature").attr("value"),
            unidadTemperatura: xml.find("temperature").attr("unit"),

            sensacion: xml.find("feels_like").attr("value"),

            humedad: xml.find("humidity").attr("value"),
            unidadHumedad: xml.find("humidity").attr("unit"),

            presion: xml.find("pressure").attr("value"),
            unidadPresion: xml.find("pressure").attr("unit"),

            velocidadViento: xml.find("wind speed").attr("value"),
            unidadViento: xml.find("wind speed").attr("unit"),

            direccionGrados: xml.find("wind direction").attr("value"),
            direccionCodigo: xml.find("wind direction").attr("code"),

            amanecer: formatearHora(xml.find("sun").attr("rise")),
            atardecer: formatearHora(xml.find("sun").attr("set")),

            icono: xml.find("weather").attr("icon"),
            descripcion: xml.find("weather").attr("value")
        };
    }

    mostrarMeteorologia() {
        const hoy = new Date();

        const fecha = String(hoy.getDate()).padStart(2, "0") + "/" +
                      String(hoy.getMonth() + 1).padStart(2, "0") + "/" +
                      hoy.getFullYear();

        const m = this.meteo;

        const seccion = $("<section>");

        const titulo = $("<h3>")
            .text("El tiempo meteorológico hoy (" + fecha + ")");

        const icono = $("<img>")
            .attr("src", "https://openweathermap.org/img/wn/" + m.icono + "@2x.png")
            .attr("alt", "Icono del tiempo: " + m.descripcion);

        const lista = $("<ul>");

        lista.append($("<li>").text("Temperatura actual: " + m.temperatura + " °C"));
        lista.append($("<li>").text("Sensación térmica: " + m.sensacion + " °C"));
        lista.append($("<li>").text("Humedad: " + m.humedad + " " + m.unidadHumedad));
        lista.append($("<li>").text("Presión atmosférica: " + m.presion + " " + m.unidadPresion));
        lista.append($("<li>").text("Velocidad del viento: " + m.velocidadViento + " " + m.unidadViento));
        lista.append($("<li>").text("Dirección del viento: " + m.direccionGrados + "° (" + m.direccionCodigo + ")"));
        lista.append($("<li>").text("Salida del sol: " + m.amanecer));
        lista.append($("<li>").text("Puesta del sol: " + m.atardecer));
        lista.append($("<li>").text("Nombre del icono: " + m.icono));

        seccion.append(titulo);
        seccion.append(icono);
        seccion.append(lista);

        $("main").append(seccion);
    }

    mostrarError() {
        const seccion = $("<section>");

        seccion.append(
            $("<h3>").text("El tiempo meteorológico hoy")
        );

        seccion.append(
            $("<p>").text("No se han podido obtener los datos meteorológicos.")
        );

        $("main").append(seccion);
    }
}
