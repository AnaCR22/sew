class Buscador {
    constructor() {
        this.input = document.querySelector("search input");
        const lupa = document.querySelector("search label img");

        lupa.addEventListener("click", this.buscar.bind(this));
        this.input.addEventListener("keypress", (evento) => {
            if (evento.key === "Enter") this.buscar();
        });
    }

    buscar() {
        this.limpiar_busqueda();

        const resultados = [];
        const texto = this.input.value.trim();
        if (texto === "") return;

        const textoSeguro = texto.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        const regexp = new RegExp(textoSeguro, "gi");

        const walker = document.createTreeWalker(document.querySelector("body"), NodeFilter.SHOW_TEXT);
        let node = walker.nextNode();

        while (node) {
            regexp.lastIndex = 0;
            if (regexp.test(node.textContent)) resultados.push(node);
            node = walker.nextNode();
        }

        resultados.forEach(node => {
            if (!node.parentElement) return;
            const new_text = node.textContent.replaceAll(regexp, "<mark>$&</mark>");
            node.parentElement.innerHTML = new_text;
        });

        const primera = document.querySelector("mark");
        if (primera) primera.scrollIntoView({ behavior: "smooth", block: "center" });
    }

    limpiar_busqueda() {
        document.querySelectorAll("mark").forEach(mark => {
            mark.replaceWith(document.createTextNode(mark.textContent));
        });
        document.querySelector("body").normalize();
    }
}

new Buscador();