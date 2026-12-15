# -*- coding: utf-8 -*-
"""
Genera un archivo SVG con la perfilería/altimetría de una etapa ciclista
leyendo los datos desde un archivo XML.

@version 1.0 2026
"""

import xml.etree.ElementTree as ET

class Svg(object):
    """
    Genera archivos SVG con rectángulos, círculos, líneas, polilíneas y texto.
    Basado en el diseño del profesor Juan Manuel Cueva Lovelle.
    """
    def __init__(self):
        self.raiz = ET.Element('svg', xmlns="http://www.w3.org/2000/svg", version="1.1")

    def addRect(self, x, y, width, height, fill, strokeWidth, stroke):
        ET.SubElement(self.raiz, 'rect',
                      x=str(x),
                      y=str(y),
                      width=str(width),
                      height=str(height),
                      fill=fill, 
                      stroke_width=str(strokeWidth),
                      stroke=stroke)

    def addCircle(self, cx, cy, r, fill):
        ET.SubElement(self.raiz, 'circle',
                      cx=str(cx),
                      cy=str(cy),
                      r=str(r),
                      fill=fill)

    def addLine(self, x1, y1, x2, y2, stroke, strokeWidth):
        ET.SubElement(self.raiz, 'line',
                      x1=str(x1),
                      y1=str(y1),
                      x2=str(x2),
                      y2=str(y2),
                      stroke=stroke,
                      stroke_width=str(strokeWidth))

    def addPolyline(self, points, stroke, strokeWidth, fill):
        ET.SubElement(self.raiz, 'polyline',
                      points=points,
                      stroke=stroke,
                      stroke_width=str(strokeWidth),
                      fill=fill)

    def addText(self, texto, x, y, fontFamily, fontSize, style):
        text_elem = ET.SubElement(self.raiz, 'text',
                                  x=str(x),
                                  y=str(y),
                                  font_family=fontFamily,
                                  font_size=str(fontSize),
                                  style=style)
        text_elem.text = str(texto)

    def escribir(self, nombreArchivoSVG):
        arbol = ET.ElementTree(self.raiz)
        ET.indent(arbol)
        arbol.write(nombreArchivoSVG, encoding='utf-8', xml_declaration=True)


class Xml2Altimetria(object):
    """
    Parsea un archivo XML de una etapa y genera su perfil altimétrico en SVG.
    """
    def __init__(self, archivo_xml):
        self.archivo_xml = archivo_xml
        # Namespace correspondiente al documento etapaEsquema.xml
        self.ns = {'ns': 'http://www.uniovi.es'}
        self.puntos = []
        self.nombre_etapa = ""

    def parse_xml(self):
        """
        Extrae la información de distancia y altitud del XML usando ElementTree de Python.
        """
        tree = ET.parse(self.archivo_xml)
        root = tree.getroot()

        # Extraer el nombre de la etapa
        elem_nombre = root.find('ns:nombre', self.ns)
        if elem_nombre is not None and elem_nombre.text:
            self.nombre_etapa = elem_nombre.text.strip()

        # Extraer puntos anónimos
        for punto in root.findall('.//ns:puntosAnonimos/ns:punto', self.ns):
            dist_elem = punto.find('ns:distancia', self.ns)
            alt_elem = punto.find('ns:coordenadas/ns:altitud', self.ns)

            if dist_elem is not None and alt_elem is not None:
                try:
                    dist = float(dist_elem.text.strip())
                    alt = float(alt_elem.text.strip())
                    nombre = punto.get('nombre', '')
                    self.puntos.append({'distancia': dist, 'altitud': alt, 'nombre': nombre})
                except ValueError:
                    continue

        # Ordenar puntos por distancia recorrida
        self.puntos.sort(key=lambda p: p['distancia'])

    def generar_altimetria(self, archivo_salida="altimetria.svg"):
        """
        Genera el gráfico SVG proyectando las distancias y altitudes.
        """
        self.parse_xml()

        if not self.puntos:
            print("No se encontraron puntos válidos en el XML.")
            return

        svg = Svg()

        # Configuración del lienzo SVG
        ancho_canvas = 800
        alto_canvas = 400
        margen = 50

        # Fondo del gráfico
        svg.addRect(0, 0, ancho_canvas, alto_canvas, '#f8f9fa', 1, '#cccccc')

        # Título de la etapa
        svg.addText(f"Altimetría: {self.nombre_etapa}", margen, 30, 'sans-serif', 16, 'font-weight: bold;')

        # Rangos para normalización de coordenadas
        max_dist = max(p['distancia'] for p in self.puntos)
        max_alt = max(p['altitud'] for p in self.puntos)
        min_alt = min(p['altitud'] for p in self.puntos)

        # Evitar división por cero
        rango_dist = max_dist if max_dist > 0 else 1
        rango_alt = (max_alt - min_alt) if max_alt != min_alt else 1

        ancho_util = ancho_canvas - (2 * margen)
        alto_util = alto_canvas - (2 * margen)

        # Mapeo de puntos XML a coordenadas SVG (invertimos Y porque el eje Y del SVG crece hacia abajo)
        puntos_svg_coords = []
        for p in self.puntos:
            x = margen + (p['distancia'] / rango_dist) * ancho_util
            y = (alto_canvas - margen) - ((p['altitud'] - min_alt) / rango_alt) * alto_util
            puntos_svg_coords.append((x, y, p))

        # Dibujar ejes
        svg.addLine(margen, alto_canvas - margen, ancho_canvas - margen, alto_canvas - margen, '#333333', 2) # Eje X
        svg.addLine(margen, margen, margen, alto_canvas - margen, '#333333', 2)                             # Eje Y

        # Crear la cadena para la polilínea del perfil
        str_puntos = " ".join([f"{x:.2f},{y:.2f}" for x, y, _ in puntos_svg_coords])
        svg.addPolyline(str_puntos, '#e63946', 3, 'none')

        # Dibujar los vértices y nombres de los puntos
        for x, y, p in puntos_svg_coords:
            svg.addCircle(x, y, 4, '#1d3557')
            if p['nombre']:
                svg.addText(p['nombre'], x - 10, y - 10, 'sans-serif', 10, 'fill: #1d3557;')

        # Guardar el archivo final
        svg.escribir(archivo_salida)
        print(f"Archivo de altimetría generado correctamente: {archivo_salida}")


def main():
    generator = Xml2Altimetria("etapaEsquema.xml")
    generator.generar_altimetria("altimetria.svg")

if __name__ == "__main__":
    main()