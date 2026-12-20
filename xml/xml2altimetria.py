# xml2altimetria.py
# -*- coding: utf-8 -*-

import xml.etree.ElementTree as ET

class GeneradorSVG:
    """
    Genera archivos SVG con polilíneas, líneas y texto
    """

    def __init__(self, ancho, alto):
        self.raiz = ET.Element("svg", xmlns="http://www.w3.org/2000/svg")
        self.raiz.attrib["width"] = str(ancho)
        self.raiz.attrib["height"] = str(alto)
        self.raiz.attrib["viewBox"] = f"0 0 {ancho} {alto}"

    def addLine(self, x1, y1, x2, y2, stroke, strokeWidth):
        line = ET.SubElement(self.raiz, 'line', x1=str(x1), y1=str(y1), x2=str(x2), y2=str(y2), stroke=stroke)
        line.set("stroke-width", str(strokeWidth))

    def addPolyline(self, points, stroke, strokeWidth, fill):
        polyline = ET.SubElement(self.raiz, 'polyline', points=points, stroke=stroke, fill=fill)
        polyline.set("stroke-width", str(strokeWidth))

    def addText(self, text, x, y, fontSize=14, style="", transform=""):
        attrs = {"x": str(x), "y": str(y), "font-size": str(fontSize)}
        if style:
            attrs["style"] = style
        if transform:
            attrs["transform"] = transform    
        ET.SubElement(self.raiz,'text', attrs).text = text

    def escribir(self, nombreArchivoSVG):
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoSVG, encoding='utf-8', xml_declaration=True)

    def ver(self):
        print("\nElemento raiz =", self.raiz.tag)
        for hijo in self.raiz.findall('.//'):
            print("Elemento =", hijo.tag, "Atributos =", hijo.attrib)

class LectorEtapaXML:

    # Namespace del XML
    ns = {"u": "http://www.uniovi.es"}

    def __init__(self, rutaXml):
        self.rutaXml = rutaXml
        self.raiz = None

    def cargar(self):
        try:
            self.raiz = ET.parse(self.rutaXml).getroot()
            return True
        except (IOError, ET.ParseError) as error:
            print(f"Error procesando el archivo XML: {error}")
            return False

    def obtenerLongitudEtapa(self):
        texto = self.raiz.findtext("u:longitudEtapa", namespaces=self.ns)
        return float(texto)

    def obtenerAltitudOrigen(self):
        texto = self.raiz.findtext("u:puntoOrigen/u:punto/u:altitudPunto", namespaces=self.ns)
        return float(texto)

    def obtenerAltitudFinal(self):
        texto = self.raiz.findtext("u:puntoFinal/u:punto/u:altitudPunto", namespaces=self.ns)
        return float(texto)
    
    def extraerDistanciaAltitud(self, elemento):
        distancia = elemento.findtext("u:distancia", namespaces=self.ns)
        altitud = elemento.findtext("u:punto/u:altitudPunto", namespaces=self.ns)
        nombre = elemento.findtext("u:nombrePunto", namespaces=self.ns)
        return float(distancia), float(altitud), nombre

    def obtenerPuntosAnonimos(self):
        anonimos = self.raiz.findall("u:puntosAnonimos/u:puntoAnonimo", self.ns)
        return [self.extraerDistanciaAltitud(a) for a in anonimos]

    def obtenerSprints(self):
        puntos = []
        for sprint in self.raiz.findall("u:hitos/u:sprintIntermedio", self.ns):
            distancia, altitud, _ = self.extraerDistanciaAltitud(sprint)
            puntos.append((distancia, altitud, "Sprint intermedio"))
        return puntos

    def obtenerPuertos(self):
        puntos = []
        for puerto in self.raiz.findall("u:hitos/u:puertoMontana", self.ns):
            distancia, altitud, _ = self.extraerDistanciaAltitud(puerto)
            puntos.append((distancia, altitud, "Puerto " + puerto.get("categoria")))
        return puntos

    def obtenerPerfilCompleto(self):
        intermedios = self.obtenerPuntosAnonimos() + self.obtenerSprints() + self.obtenerPuertos()
        intermedios.sort(key=lambda punto: punto[0])

        origen = (0.0, self.obtenerAltitudOrigen(), "Salida")
        final = (self.obtenerLongitudEtapa(), self.obtenerAltitudFinal(), "Meta")

        return [origen] + intermedios + [final]
    
class ConversorAltimetria:
    margen = 50
    ancho = 1000
    alto = 600
    altoPerfil = 250

    def __init__(self, rutaEntrada, rutaSalida):
        self.rutaEntrada = rutaEntrada
        self.rutaSalida = rutaSalida
        self.maxDist = 0.0
        self.maxAlt = 0

    def escalarX(self, distancia):
        return self.margen + distancia / self.maxDist * (self.ancho - 2 * self.margen)

    def escalarY(self, altitud):
        return self.alto - self.margen - altitud / self.maxAlt * self.altoPerfil
    
    def ejecutar(self):
        lector = LectorEtapaXML(self.rutaEntrada)
        if not lector.cargar():
            return

        perfil = lector.obtenerPerfilCompleto()
        altitudes = [p[1] for p in perfil]

        self.maxDist = lector.obtenerLongitudEtapa()
        self.maxAlt = (int(max(altitudes)) // 200 + 1) * 200

        svg = GeneradorSVG(self.ancho, self.alto)
        xInicio = self.escalarX(0)
        xFin = self.escalarX(self.maxDist)
        yEje = self.escalarY(0)

        # eje Y con la escala cada 50 m
        svg.addLine(xInicio, yEje, xInicio, self.escalarY(self.maxAlt),
                    stroke="gray", strokeWidth="1")
        for altitud in range(0, self.maxAlt + 1, 50):
            svg.addText(f"{altitud} m", xInicio - 45, self.escalarY(altitud) + 4, fontSize=11)

        puntos = [f"{self.escalarX(d):.2f},{self.escalarY(a):.2f}" for d, a, _ in perfil]
        puntos.append(f"{xFin:.2f},{yEje:.2f}")
        puntos.append(f"{xInicio:.2f},{yEje:.2f}")
        svg.addPolyline(" ".join(puntos), stroke="red", strokeWidth="2", fill="mistyrose")

        # eje X
        svg.addLine(xInicio, yEje, xFin, yEje,
                    stroke="gray", strokeWidth="1")
        svg.addText("Distancia (km)", (xInicio + xFin) / 2, yEje + 40,
                    fontSize=13, style="text-anchor: middle;")

        yNombres = self.escalarY(self.maxAlt) - 10
        for d, a, nombre in perfil:
            if nombre is not None:
                x = self.escalarX(d)
                svg.addLine(x, yEje, x, yNombres, stroke="black", strokeWidth="1")
                svg.addText(f"{nombre} / {int(a)} m", x + 4, yNombres - 5, fontSize=13,
                            style="font-weight: bold;", transform=f"rotate(-90 {x + 4} {yNombres - 5})")
                svg.addText(f"{d:g}", x, yEje + 18, fontSize=11,
                            style="text-anchor: middle;")

        svg.escribir(self.rutaSalida)
        print(f"Creado el archivo: {self.rutaSalida}")

if __name__ == "__main__":
    ConversorAltimetria("etapaEsquema.xml", "altimetria.svg").ejecutar()