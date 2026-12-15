import sys
from lxml import etree

class Xml2Kml:
    def __init__(self, archivo_xml="etapaEsquema.xml", archivo_kml="etapa.kml"):
        self.archivo_xml = archivo_xml
        self.archivo_kml = archivo_kml
        self.tree = None
        # Espacio de nombres declarado en el XML
        self.ns = {'uni': 'http://www.uniovi.es'}

    def cargar_xml(self):
        """Carga el archivo XML y genera el árbol DOM en memoria."""
        try:
            parser = etree.XMLParser(remove_blank_text=True)
            self.tree = etree.parse(self.archivo_xml, parser)
        except Exception as e:
            print(f"Error al cargar el archivo XML: {e}")
            sys.exit(1)

    def _extraer_coordenadas(self, nodo):
        """Método auxiliar para extraer longitud, latitud y altitud de un nodo de coordenadas."""
        longitud = nodo.xpath('./uni:longitud/text()', namespaces=self.ns)[0].strip()
        latitud = nodo.xpath('./uni:latitud/text()', namespaces=self.ns)[0].strip()
        altitud = nodo.xpath('./uni:altitud/text()', namespaces=self.ns)[0].strip()
        return longitud, latitud, altitud

    def obtener_salida(self):
        """Extrae la información y coordenadas del punto de Salida mediante XPath."""
        nodo = self.tree.xpath('/uni:etapa/uni:salida', namespaces=self.ns)[0]
        nombre = nodo.xpath('./uni:lugar/text()', namespaces=self.ns)[0].strip()
        coords_nodo = nodo.xpath('./uni:coordenadas', namespaces=self.ns)[0]
        lon, lat, alt = self._extraer_coordenadas(coords_nodo)
        return {'nombre': f"Salida: {nombre}", 'lon': lon, 'lat': lat, 'alt': alt, 'estilo': '#rojo'}

    def obtener_meta(self):
        """Extrae la información y coordenadas del punto de Meta mediante XPath."""
        nodo = self.tree.xpath('/uni:etapa/uni:meta', namespaces=self.ns)[0]
        nombre = nodo.xpath('./uni:lugar/text()', namespaces=self.ns)[0].strip()
        coords_nodo = nodo.xpath('./uni:coordenadas', namespaces=self.ns)[0]
        lon, lat, alt = self._extraer_coordenadas(coords_nodo)
        return {'nombre': f"Meta: {nombre}", 'lon': lon, 'lat': lat, 'alt': alt, 'estilo': '#rojo'}

    def obtener_puertos(self):
        """Extrae los puertos de montaña mediante XPath."""
        puertos = []
        nodos = self.tree.xpath('/uni:etapa/uni:hitos/uni:puertosMontana/uni:puerto', namespaces=self.ns)
        for nodo in nodos:
            nombre_list = nodo.xpath('./uni:nombre/text()', namespaces=self.ns)
            nombre = nombre_list[0].strip() if nombre_list and nombre_list[0].strip() else "Puerto de Montaña"
            categoria = nodo.xpath('./@type')[0] if nodo.xpath('./@type') else ""
            coords_nodo = nodo.xpath('./uni:coordenadas', namespaces=self.ns)[0]
            lon, lat, alt = self._extraer_coordenadas(coords_nodo)
            puertos.append({
                'nombre': f"{nombre} ({categoria})" if categoria else nombre,
                'lon': lon, 'lat': lat, 'alt': alt, 'estilo': '#verde'
            })
        return puertos

    def obtener_sprints(self):
        """Extrae los sprints intermedios mediante XPath."""
        sprints = []
        nodos = self.tree.xpath('/uni:etapa/uni:hitos/uni:sprints/uni:sprint', namespaces=self.ns)
        for nodo in nodos:
            nombre = nodo.xpath('./uni:nombre/text()', namespaces=self.ns)[0].strip()
            coords_nodo = nodo.xpath('./uni:coordenadas', namespaces=self.ns)[0]
            lon, lat, alt = self._extraer_coordenadas(coords_nodo)
            sprints.append({'nombre': nombre, 'lon': lon, 'lat': lat, 'alt': alt, 'estilo': '#azul'})
        return sprints

    def obtener_puntos_anonimos(self):
        """Extrae los puntos anónimos/intermedios mediante XPath (limitados a 30 máximo)."""
        puntos = []
        nodos = self.tree.xpath('/uni:etapa/uni:hitos/uni:puntosAnonimos/uni:punto', namespaces=self.ns)
        
        # Limitar a 30 puntos según especificación del ejercicio
        for nodo in nodos[:30]:
            nombre_attr = nodo.xpath('./@nombre')
            nombre = nombre_attr[0] if nombre_attr else "Punto intermedio"
            coords_nodo = nodo.xpath('./uni:coordenadas', namespaces=self.ns)[0]
            lon, lat, alt = self._extraer_coordenadas(coords_nodo)
            puntos.append({'nombre': nombre, 'lon': lon, 'lat': lat, 'alt': alt, 'estilo': '#amarillo'})
        return puntos

    def generar_kml(self):
        """Escribe el contenido del archivo KML con marcas y trazado continuo de la ruta."""
        salida = self.obtener_salida()
        meta = self.obtener_meta()
        puertos = self.obtener_puertos()
        sprints = self.obtener_sprints()
        puntos_anonimos = self.obtener_puntos_anonimos()

        # Lista global de marcas para visualizar como Placemarks individuales
        todos_los_puntos = [salida] + puntos_anonimos + sprints + puertos + [meta]

        # Construcción del archivo KML
        prologo = """<?xml version="1.0" encoding="UTF-8"?>
<kml xmlns="http://www.opengis.net/kml/2.2">
<Document>
  <name>Planimetría de la Etapa</name>
  <description>Recorrido y puntos clave generados desde XML</description>

  <!-- Estilos de color para los iconos (Formato KML: aabbggrr) -->
  <Style id="rojo">
    <IconStyle>
      <color>ff0000ff</color>
      <scale>1.2</scale>
      <Icon><href>http://maps.google.com/mapfiles/kml/pushpin/ylw-pushpin.png</href></Icon>
    </IconStyle>
  </Style>
  <Style id="verde">
    <IconStyle>
      <color>ff00ff00</color>
      <scale>1.1</scale>
      <Icon><href>http://maps.google.com/mapfiles/kml/pushpin/ylw-pushpin.png</href></Icon>
    </IconStyle>
  </Style>
  <Style id="azul">
    <IconStyle>
      <color>ffff0000</color>
      <scale>1.1</scale>
      <Icon><href>http://maps.google.com/mapfiles/kml/pushpin/ylw-pushpin.png</href></Icon>
    </IconStyle>
  </Style>
  <Style id="amarillo">
    <IconStyle>
      <color>ff00ffff</color>
      <scale>0.9</scale>
      <Icon><href>http://maps.google.com/mapfiles/kml/pushpin/ylw-pushpin.png</href></Icon>
    </IconStyle>
  </Style>
  <Style id="lineaRuta">
    <LineStyle>
      <color>ff0000ff</color>
      <width>4</width>
    </LineStyle>
  </Style>
"""

        epilogo = """</Document>
</kml>"""

        with open(self.archivo_kml, 'w', encoding='utf-8') as f:
            f.write(prologo)

            # 1. Escribir Marcas de Posición (Placemarks)
            for p in todos_los_puntos:
                f.write(f"""  <Placemark>
    <name>{p['nombre']}</name>
    <styleUrl>{p['estilo']}</styleUrl>
    <Point>
      <coordinates>{p['lon']},{p['lat']},{p['alt']}</coordinates>
    </Point>
  </Placemark>\n""")

            # 2. Escribir la Línea de Ruta (LineString)
            f.write("""  <Placemark>
    <name>Trazado de la Etapa</name>
    <styleUrl>#lineaRuta</styleUrl>
    <LineString>
      <extrude>1</extrude>
      <tessellate>1</tessellate>
      <coordinates>\n""")

            # Coordenadas ordenadas para formar la línea continua de la etapa
            for p in todos_los_puntos:
                f.write(f"        {p['lon']},{p['lat']},{p['alt']}\n")

            f.write("""      </coordinates>
    </LineString>
  </Placemark>\n""")

            f.write(epilogo)

        print(f"Archivo KML '{self.archivo_kml}' generado correctamente.")

    def procesar(self):
        """Coordinador del flujo de ejecución."""
        self.cargar_xml()
        self.generar_kml()

if __name__ == "__main__":
    conversor = Xml2Kml(archivo_xml="etapaEsquema.xml", archivo_kml="etapa.kml")
    conversor.procesar()