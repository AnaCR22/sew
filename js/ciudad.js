class Ciudad {
    
    constructor(nombreCiudad, pais, gentilicio) {
        this.nombreCiudad = nombreCiudad;
        this.pais = pais;
        this.gentilicio = gentilicio;
    }

    rellenarAtributos(poblacion, lat, lon) {
        this.poblacion = poblacion;
        this.lat = lat;
        this.lon = lon;
    }

    getCiudad() {
        return this.nombreCiudad;
    }

    getPais() {
        return this.pais;
    }

    getInformacionSecundaria(){
        return  "<ul>"+
                "<li>Gentilicio: " + this.gentilicio + "</li>" +
                "<li>Población: " + this.poblacion + "</li>" +
                "</ul>";
    }

    escribeCoordenadas(){
        const section = document.querySelector("h2 + section");

        const p = document.createElement("p");
        p.textContent = "Coordenadas: " + this.lat + ", " + this.lon;
        section.appendChild(p);
    }

    getMeteorologia() {
        const url = "https://api.openweathermap.org/data/2.5/weather" +
        "?lat=" + this.lat + "&lon=" + this.lon +
        "&mode=xml&units=metric&lang=es&appid=bc7e70e1dcf1442bb543b600019f85a2";

        $.ajax({
            dataType: "xml",
            url: url,
            method: "GET",
            success: (datos) => {  
                this.datos = datos;
                this.procesarXML();
            },
            error: function() {
                console.error("Error al obtener los datos meteorológicos");
            }
        });
    }

    procesarXML() {
        const xml = $(this.datos);

        const temperatura = xml.find("temperature").attr("value");
        const sensacion   = xml.find("feels_like").attr("value");
        const humedad     = xml.find("humidity").attr("value");
        const presion     = xml.find("pressure").attr("value");
        const velocidad   = xml.find("wind > speed").attr("value");
        const direccion   = xml.find("wind > direction").attr("code");
        const amanecer    = xml.find("city > sun").attr("rise");
        const atardecer   = xml.find("city > sun").attr("set");
        const icono       = xml.find("weather").attr("icon");
        const descripcion = xml.find("weather").attr("value");

        const hoy = new Date().toLocaleDateString("es-ES",
            { day: "2-digit", month: "2-digit", year: "numeric" });
        const hora = (utc) => new Date(utc + "Z").toLocaleTimeString("es-ES",
            { hour: "2-digit", minute: "2-digit" });

        const seccion = $("<section>");
        seccion.append($("<h3>").text("El tiempo meteorológico hoy (" + hoy + ")"));
        seccion.append($("<img>").attr({
            src: "https://openweathermap.org/img/wn/" + icono + "@2x.png",
            alt: descripcion,
            width: 100,
            height: 100
        }));

        const lista = $("<ul>");
        lista.append($("<li>").text("Temperatura: " + temperatura + " °C"));
        lista.append($("<li>").text("Sensación térmica: " + sensacion + " °C"));
        lista.append($("<li>").text("Humedad: " + humedad + " %"));
        lista.append($("<li>").text("Presión: " + presion + " hPa"));
        lista.append($("<li>").text("Viento: " + velocidad + " m/s, dirección " + direccion));
        lista.append($("<li>").text("Salida del sol: " + hora(amanecer)));
        lista.append($("<li>").text("Puesta del sol: " + hora(atardecer)));
        seccion.append(lista);

        $("main").append(seccion);
    }
}

const ciudad = new Ciudad("Dos Hermanas", "España", "nazareno");
ciudad.rellenarAtributos(146522, 37.2521681, -5.9598480);

const section = document.createElement("section");

const h3 = document.createElement("h3");
h3.textContent = ciudad.getCiudad() + " - " + ciudad.getPais();
section.appendChild(h3);

section.insertAdjacentHTML("beforeend", ciudad.getInformacionSecundaria());

const h2 = document.querySelector("main > h2");
h2.insertAdjacentElement("afterend", section);

ciudad.escribeCoordenadas();

ciudad.getMeteorologia();
