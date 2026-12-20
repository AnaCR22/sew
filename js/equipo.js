class Ciclista {
    constructor(nombre, apellidos, dorsal, nacionalidad,  nacionalidadCodigo, fechaNacimiento) {
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nacionalidadCodigo = nacionalidadCodigo;
        this.fechaNacimiento = fechaNacimiento;
    }

    getNombreCompleto() {
        return this.nombre + " – " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

class Equipo {

    constructor(nombreEquipo, codigoUCI, pais){
        this.nombreEquipo = nombreEquipo;
        this.codigoUCI = codigoUCI;
        this.pais = pais;
        this.alineacion = [];
    }

    rellenarAtributos(director, categoria, paginaWeb){
        this.director = director;
        this.categoria = categoria;
        this.paginaWeb = paginaWeb;
    }

    datosBasicos(){
        return this.nombreEquipo + " - " + this.codigoUCI;
    }

    getPais(){
        return this.pais;
    }

    getInformacionSecundaria(){
        return  "<ul>"+
                "<li>Director: " + this.director + "</li>" +
                "<li>Categoría: " + this.categoria + "</li>" +
                "</ul>";
    }

    getPaginaWeb(){
        const section = document.querySelector("section");

        const a = document.createElement("a");
        a.href = this.paginaWeb;
        a.textContent = "Página web del equipo";
        section.appendChild(a);
    }

    async leerEquipo() {
        try {
            const respuesta = await fetch("js/recursos/lavuelta.json");
            if (!respuesta.ok) throw new Error("No se pudo leer lavuelta.json");
            const datos = await respuesta.json();

            const miEquipo = datos.equipos.find(e => e.codigo_uci === this.codigoUCI);
            if (!miEquipo) throw new Error("Equipo no encontrado");

            this.alinearCiclistas(miEquipo.corredores);
        } catch (error) {
            console.error(error.message);
        }
    }

    alinearCiclistas(corredores){
        corredores.forEach(c => {
            const ciclista = new Ciclista(c.nombre, c.apellidos, c.dorsal, c.nacionalidad, c.nacionalidad_codigo, c.fecha_nacimiento);
            this.alineacion.push(ciclista);
        });
    }

    mostrarAlineacion(){
        const ordenados = [...this.alineacion].sort((a, b) => a.getDorsal() - b.getDorsal());
        const section = document.querySelector("main > section:last-of-type");

        ordenados.forEach(c => {
            const article = document.createElement("article");
            const h4 = document.createElement("h4");
            h4.textContent = c.getNombreCompleto();
            article.appendChild(h4);

            const img = document.createElement("img");
            img.src = "multimedia/icono-ciclista.png";
            img.alt = "Ciclista " + c.getNombreCompleto();
            img.width = 128;
            img.height = 128;
            article.appendChild(img);

            const p1 = document.createElement("p");
            p1.textContent = "Dorsal: " + c.getDorsal();
            article.appendChild(p1);

            const p2 = document.createElement("p");
            p2.textContent = c.getInformacionAdicional();
            article.appendChild(p2);

            section.appendChild(article);
        });
    }
}

const equipo = new Equipo("Soudal Quick-Step", "SOQ", "Bélgica");
equipo.rellenarAtributos("Tom Steels", "UCI WorldTeam", "https://www.lavuelta.es/es/equipo/SOQ/soudal-quick-step");

const section = document.createElement("section");

const h3 = document.createElement("h3");
h3.textContent = equipo.datosBasicos() + " - " + equipo.getPais();
section.appendChild(h3);

section.insertAdjacentHTML("beforeend", equipo.getInformacionSecundaria());

const h2 = document.querySelector("main > h2");
h2.insertAdjacentElement("afterend", section);

equipo.getPaginaWeb();
equipo.leerEquipo().then(() => equipo.mostrarAlineacion());