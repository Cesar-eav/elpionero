# Data Valparaíso: cómo se actualiza

`/data-valparaiso` muestra datos públicos de la comuna con su fuente. Cada indicador es un archivo en
`resources/data/valparaiso/{clave}.json`; la página, el CSV y la página propia (`/data-valparaiso/{clave}`)
salen de ahí. **No hay base de datos ni panel**: se corrige o actualiza editando el JSON y haciendo deploy.

## Reglas

- **Ninguna cifra sin fuente**: `fuentes` (nombre + URL `https://`) y `consultado` (AAAA-MM-DD). Lo vigila
  `DataValparaisoTest`.
- **Copiar, no recalcular.** Las cifras van tal como las publica la fuente. Si dos fuentes no calzan, se usa la
  más reciente y se explica en `nota`; si no se puede confirmar, la cifra no entra.
- **No mezclar mediciones.** Si la fuente cambió de método (CASEN 2024, DMCS → CEAD), es otro indicador.
- **Territorio**: comuna de Valparaíso (código 5101), comparada con la región y el país. Si es otro territorio
  (la ciudad antes de 1992, el Gran Valparaíso), se dice en el nombre de la serie.
- Los textos de cada sección (`resources/views/datos/secciones/*.blade.php`) leen las cifras de los JSON:
  al cambiar un dato, revisar que la frase siga siendo cierta (p. ej. «más que en el país»).

## Formato del JSON

```json
{
    "clave": "igual-al-nombre-del-archivo",
    "titulo": "Lo que se mide, en castellano",
    "tipo": "lineas | barras",
    "unidad": "personas | % de las personas | …",
    "decimales": 1,
    "destacar": 0,
    "agrupar": 8,
    "origen": "Quién produce el dato (INE, CASEN…)",
    "fuentes": [{"nombre": "Dónde lo vimos", "url": "https://…"}],
    "consultado": "2026-12-20",
    "nota": "Lo que hay que saber para leerlo bien",
    "series": [{"nombre": "Comuna de Valparaíso", "corto": "Comuna", "puntos": [[2024, 284938]]}]
}
```

- `lineas`: años numéricos; las series pueden tener años distintos (huecos permitidos).
- `barras`: categorías de texto; **todas las series con las mismas categorías y en el mismo orden**.
- Color: se destaca la serie «Comuna…» (o la que diga `destacar`, o la última); las demás van en tinta y gris.
- `agrupar` (barras): deja las N mayores y suma el resto en «Otros rubros» (el CSV trae todo).
- Para agregar un indicador a la página, sumarlo a `Datos::SECCIONES` (`app/Support/Datos.php`).

## Calendario por fuente

| Fuente | Indicadores | Cuándo se actualiza | Cómo |
|---|---|---|---|
| BCN, Reporte Comunal | casi todos (censo, CASEN, SII, SINIM, Mineduc, DEIS, CEAD, Servel) | una vez al año (~julio) | `php artisan datos:bcn 2027` y comparar |
| INE, Censo | población | cada 7-10 años (próximo: ¿2031?) | BCN o INE |
| CASEN (MDSF) | pobreza | cada 2-3 años; la comunal sale ~1 año después | BCN, Observatorio Social |
| SII, Estadísticas de Empresas | trabajo y empresas | anual (~mayo) | BCN (reporte siguiente) |
| SINIM (SUBDERE) | municipio | anual (~abril) | BCN o sinim.gov.cl |
| CEAD | seguridad | trimestral; la BCN publica el año cerrado | BCN o cead.spd.gov.cl |
| Agencia de Calidad / Mineduc | educación | anual | BCN |
| DEIS (Minsal) | salud | anual, con ~2 años de atraso | BCN |
| Puerto Valparaíso / prensa portuaria | puerto | enero-febrero (cierre del año) | puertovalparaiso.cl, PortalPortuario, MundoMarítimo |
| Servel | participación | tras cada elección | BCN o servel.cl |

`php artisan datos:bcn {año}` baja el reporte y deja sus tablas en `storage/app/datos-crudos/bcn-{año}.txt`
(no se versiona). **No cambia ningún dato**: se compara y se copia a mano. Si el año aún no existe, la BCN
muestra el último reporte (el comando avisa).

Ojo al copiar de la BCN:
- Corrige cifras de años anteriores (SII, CEAD): para cada año usar el reporte más reciente que lo trae.
- Algunos reportes no traen la fila «Total»: sumar los rubros y comprobar con otro año que sí la tenga.
- Hay errores de origen (p. ej. el plebiscito 2022 de la comuna aparece con 5.844 inscritos): no copiarlos.

## Pendiente (bajar a mano, con la extensión de Chrome)

Las páginas del INE y del Banco Central no se dejan descargar en forma automática:

1. **Cesantía del Gran Valparaíso** (INE, Encuesta Nacional de Empleo). En
   `regiones.ine.gob.cl` → Región de Valparaíso → Estadísticas → Ocupación y desocupación → Boletines, bajar el
   boletín del trimestre octubre-diciembre de cada año (2010 en adelante) y anotar la tasa de desocupación de la
   **Conurbación Gran Valparaíso**, la región y el país. Guardar los PDF en `storage/app/datos-crudos/ine/`.
   Alternativa: Banco Central, Base de Datos Estadísticos, «Tasa de desocupación regional» (solo región).
2. **Puerto, años que faltan** (2009-2013 y 2015-2020): memorias anuales de EPV en puertovalparaiso.cl
   (Transparencia → Memorias) o el Plan Maestro 2023 (cuadro 1.7).
3. **Cruceros** (recaladas y pasajeros por temporada): EPV o el Boletín Estadístico Marítimo de DIRECTEMAR.
