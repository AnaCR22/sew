class Carrusel {
        
    constructor(busqueda) {
        this.busqueda = busqueda;
        this.actual = 0;
        this.maximo = 4;
        this.fotografias = [];
        this.url = "https://api.flickr.com/services/feeds/photos_public.gne?jsoncallback=?";
    }

    getFotografias() {
        $.getJSON(this.url, {
            tags: this.busqueda,
            tagmode: "any",
            format: "json"
        })
        .done((datos) => {
            this.datos = datos;
            this.procesarJSONFotografias();
            this.mostrarFotografias();
        })
        .fail(() => {
            console.error("Error cargando las imágenes públicas de Flickr");
        });
    }

    procesarJSONFotografias() {
        for (let i = 0; i <= this.maximo && i < this.datos.items.length; i++) {
            let url = this.datos.items[i].media.m; 
            url = url.replace("_m.jpg", "_z.jpg");
            this.fotografias.push(url);
        }
    }

    mostrarFotografias() {
        const article = $("<article>");
        article.append($("<h2>").text("Instantáneas de LaVuelta"));
        article.append($("<img>").attr({ src: this.fotografias[0], alt: "Foto relacionada con La Vuelta 2026" }));
        $("main > h2").after(article);
        
        setInterval(this.cambiarFotografia.bind(this), 3000);
    }

    cambiarFotografia() {
        this.actual = this.actual < this.maximo ? this.actual + 1 : 0;
        $("article h2 + img").attr("src", this.fotografias[this.actual]);
    }
}

const carrusel = new Carrusel("lavuelta2026");
carrusel.getFotografias();
