class Noticias {
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.url = "https://api.thenewsapi.com/v1/news/all";
        this.apiKey = "XDkwJE3TYCdDk9ppsyTUNTljIwC9ghqX01Jj0et8"

    }

    async buscar() {
        const url = `${this.url}?search=${encodeURIComponent(this.busqueda)}&api_token=${this.apiKey}&language=es`;

        try {
            const respuesta = await fetch(url);
            if (!respuesta.ok) throw new Error("HTTP " + respuesta.status);
            this.datos = await respuesta.json();
            this.procesarInformacion();
        } catch (error) {
            console.error("Error al obtener las noticias: " + error.message);
        }
    }

    procesarInformacion() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Noticias"));

        const lista = this.datos.data;

        if (!lista || lista.length === 0) {
            seccion.append($("<p>").text("No se han encontrado noticias."));
        } else {
            lista.forEach(noticia => {
                const articulo = $("<article>");
                articulo.append($("<h4>").text(noticia.title));
                articulo.append($("<p>").text(noticia.description || noticia.snippet));

                const enlace = $("<a>")
                    .attr("href", noticia.url)
                    .text("Leer la noticia en " + noticia.source);
                articulo.append($("<p>").append(enlace));

                seccion.append(articulo);
            });
        }

        $("main").append(seccion);
    }
}

const noticias = new Noticias("vuelta + (soudal | landa)");
noticias.buscar();
