class Etapa {
    constructor() {
        this.xml = null;

        const selector = document.querySelector("#archivoXML");
        selector.addEventListener("change", this.cargarArchivo.bind(this));
    }

    cargarArchivo(evento) {
        const archivo = evento.target.files[0];
        if (!archivo) return;

        const lector = new FileReader();
        lector.onload = () => {
            this.xml = $.parseXML(lector.result);
            this.procesarXML();
        };
        lector.onerror = () => {
            console.error("Error al leer el archivo " + archivo.name);
        };
        lector.readAsText(archivo);
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }

    actualizarTitulo() {
        const xml = $(this.xml);
        const numero = xml.find("numero").text();
        const salida = xml.find("ciudadInicial").text();
        const meta = xml.find("ciudadFinal").text();

        const [anio, mes, dia] = xml.find("fecha").text().split("-");
        const fecha = dia + "/" + mes + "/" + anio;

        $("main > h2").text("Etapa " + numero + ": " + salida + " a " + meta + " (" + fecha + ")");
    }

    formatearDuracion(iso) {
        const partes = iso.match(/PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?/);
        const h = Number(partes[1] || 0);
        const m = Number(partes[2] || 0);
        const seg = String(partes[3] || 0).padStart(2, "0");
        return h > 0 ? h + ":" + String(m).padStart(2, "0") + ":" + seg : m + ":" + seg;
    }

    generarInformacionGeneral() {
        const xml = $(this.xml);
        const coordenadas = (punto) =>
            "latitud " + xml.find(punto + " latitudPunto").text() +
            ", longitud " + xml.find(punto + " longitudPunto").text() +
            ", altitud " + Number(xml.find(punto + " altitudPunto").text()).toFixed(1) + " m";

        const seccion = $("<section>");
        seccion.append($("<h3>").text("Datos"));

        const datos = $("<ul>");
        datos.append($("<li>").text("Longitud: " + xml.find("longitudEtapa").text() + " km"));
        datos.append($("<li>").text("Desnivel: " + xml.find("desnivel").text() + " m"));
        datos.append($("<li>").text("Coordenadas de la salida: " + coordenadas("puntoOrigen")));
        datos.append($("<li>").text("Coordenadas de la meta: " + coordenadas("puntoFinal")));
        datos.append($("<li>").text("Tiempo del ganador: " + this.formatearDuracion(xml.find("tiempoGanador").text())));
        seccion.append(datos);

        seccion.append($("<h4>").text("Referencias"));
        const referencias = $("<ul>");
        xml.find("referencia").each((i, ref) => {
            const enlace = $("<a>")
                .attr({ href: $(ref).text().trim(), target: "_blank" })
                .text($(ref).attr("descripcion") + " (" + $(ref).attr("fuente") + ")");
            referencias.append($("<li>").append(enlace));
        });
        seccion.append(referencias);

        $("main > h2").after(seccion);
    }

    crearClasificacion(titulo, contenedor, etiquetas) {
        const xml = $(this.xml);
        const lista = $("<ol>");
        etiquetas.forEach(etiqueta => {
            const elemento = xml.find(contenedor + " > " + etiqueta);
            const diferencia = elemento.attr("diferencia");
            let texto = elemento.text();
            if (diferencia) texto += " (+" + this.formatearDuracion(diferencia) + ")";
            lista.append($("<li>").text(texto));
        });
        return [$("<h4>").text(titulo), lista];
    }

    generarClasificaciones() {
        const clasificados = ["primerClasificado", "segundoClasificado", "tercerClasificado"];

        const seccion = $("<section>");
        seccion.append($("<h3>").text("Clasificaciones"));
        seccion.append(this.crearClasificacion("Clasificación de la etapa", "clasificadosEtapa", clasificados));
        seccion.append(this.crearClasificacion("Clasificación general", "clasificadosGeneral", clasificados));
        seccion.append(this.crearClasificacion("Clasificación general por equipos", "equipos",
            ["primerEquipo", "segundoEquipo", "tercerEquipo"]));

        $("main").append(seccion);
    }

    generarMultimedia() {
        const xml = $(this.xml);
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Multimedia"));

        xml.find("fotografia").each((i, foto) => {
            seccion.append($("<img>").attr({
                src: $(foto).text().trim(),
                alt: $(foto).attr("descripcion")
            }));
        });

        xml.find("video").each((i, video) => {
            seccion.append($("<video>").attr({
                src: $(video).text().trim(),
                title: $(video).attr("descripcion"),
                poster: "multimedia/recorrido-poster.jpg",
                width: 640,
                height: 360,
                controls: true,
                preload: "metadata"
            }));
        });

        xml.find("sonido").each((i, sonido) => {
            seccion.append($("<audio>").attr({
                src: $(sonido).text().trim(),
                title: $(sonido).attr("descripcion"),
                controls: true,
                preload: "metadata"
            }));
        });

        $("main").append(seccion);
    }

    generarAltimetria() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Altimetría"));
        seccion.append($("<img>").attr({
            src: "xml/altimetria.svg",
            alt: "Gráfico de altimetría de la etapa",
            width: 640,
            height: 384
        }));

        $("main").append(seccion);
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }
}

class CargadorKML {
    constructor(ruta_kml) {
        this.ruta_kml = ruta_kml;
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    async leerArchivoKML() {
        try {
            const respuesta = await fetch(this.ruta_kml);
            if (!respuesta.ok) throw new Error("HTTP " + respuesta.status);
            const texto = await respuesta.text();
            this.xml = new DOMParser().parseFromString(texto, "application/xml");

            this.procesarArchivoKML();
            this.insertarCapaKML();
        } catch (error) {
            console.error("Error al leer el archivo KML: " + error.message);
        }
    }

    procesarArchivoKML() {
        const linea = this.xml.getElementsByTagName("LineString")[0];
        const coordenadas = linea.getElementsByTagName("coordinates")[0].textContent;

        this.puntos_kml = coordenadas.trim().split(/\s+/).map(punto => {
            const [lon, lat] = punto.split(",").map(Number);
            return [lat, lon];
        });
        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML() {
        const main = document.querySelector("main");

        const h3 = document.createElement("h3");
        h3.textContent = "Mapa dinámico";
        main.appendChild(h3);

        const div = document.createElement("div");
        main.appendChild(div);

        const mapa = L.map(div).setView(this.salida, 9);

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        }).addTo(mapa);

        L.marker(this.salida).addTo(mapa).bindPopup("Salida: Dos Hermanas");

        const color = getComputedStyle(document.documentElement)
            .getPropertyValue("--color-principal").trim();
        L.polyline(this.puntos_kml, { color: color, weight: 4 }).addTo(mapa);
    }
}

const etapa = new Etapa();
