# Data Valparaíso: cómo se actualiza

`/data-valparaiso` muestra datos públicos de la comuna con su fuente. Cada indicador es un archivo en
`resources/data/valparaiso/{clave}.json`; la página, el CSV y la página propia (`/data-valparaiso/{clave}`)
salen de ahí. **No hay base de datos ni panel**: se corrige o actualiza editando el JSON y haciendo deploy.

## Reglas

- **Ninguna cifra sin fuente**: `fuentes` (nombre + URL `https://`) y `consultado` (AAAA-MM-DD). Lo vigila
  `DataValparaisoTest`.
- **Copiar, no recalcular.** Las cifras van tal como las publica la fuente. Si dos fuentes no calzan, se usa la
  más reciente y se explica en `nota`; si no se puede confirmar, la cifra no entra.
- **Cálculos declarados**: el JSON guarda solo cifras de la fuente. Lo derivado (pesos de un año con el IPC, por
  habitante, «otros» = total − partes) se calcula al mostrar (`resources/js/datos/cuentas.js`), dice en pantalla que
  es cálculo de El Pionero, explica el método y nunca reemplaza la cifra original. El CSV trae la cifra de la fuente.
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

- `lineas`: años numéricos; las series pueden tener años distintos (huecos permitidos). También admite períodos de
  texto (`"ago.-oct. 2025"`): se dibujan en el orden del archivo y el eje rotula el primero, el del medio y el último.
- `barras`: categorías de texto; **todas las series con las mismas categorías y en el mismo orden**.
- `ficha`: datos sueltos que no son serie (el año del Plan Regulador): `filas: [["dato", "valor"]]` en vez de `series`.
- `subtitulo` (opcional): la línea bajo el título; úsala para decir la unidad del gráfico.
- `dividir` + `unidad_fuente`: el JSON guarda la cifra como la fuente (SINIM: miles de pesos, M$) y se muestra
  dividida (`"dividir": 1000`, `"unidad": "millones de pesos"`); tabla y gráfico en millones, CSV en M$.
- Color: se destaca la serie «Comuna…» (o la que diga `destacar`, o la última); las demás van en tinta y gris.
- `agrupar` (barras): deja las N mayores y suma el resto en «Otros rubros» (el CSV trae todo).
- `en_grafico`: nombres de las series que se dibujan (gráfico y tabla); el CSV y los exploradores usan todas. Con
  nombres de más de 20 letras, las barras rotulan con `corto`.
- Para agregar un indicador a la página, sumarlo a `Datos::SECCIONES` (`app/Support/Datos.php`): en la segunda lista
  sale en la página general y en la cuarta, solo en la vista propia de la sección.

## Vistas propias de cada sección

`/data-valparaiso/{seccion}` (p. ej. `/data-valparaiso/municipio`) existe si hay una vista
`resources/views/datos/paginas/{seccion}.blade.php`; si no, redirige al ancla de la página general. Las vistas usan
`<x-datos.pagina>` (portadilla, índice, columnas, método, todas las fuentes y CSV) y, si son interactivas,
`resources/js/datos.js` (cargado solo ahí). Las claves de sección e indicador comparten dirección: no pueden repetirse
(lo vigila `DataValparaisoTest`).

**Municipio** (`App\Support\Presupuesto::municipio()` junta los JSON para el explorador):
- Montos SINIM 2016-2025 de los Reportes Comunales BCN 2020, 2023, 2024 y 2026 (los de 2018, 2019 y 2022 no
  existen: la BCN muestra el último). 2015 solo trae porcentajes. Las seis áreas de gestión suman el gasto total y lo
  vigila un test: si no cuadra al actualizar, hay un error de copia.
- **Salud**: en Valparaíso SINIM registra en 0 % el per cápita del Minsal (en otras comunas, 58-91 %), así que el
  «aporte municipal a salud» incluye ese dinero. No compararlo entre comunas.
- **Educación**: no se publica. Los reportes 2025 y 2026 difieren en un factor 10 para el aporte de 2023 y 2024.
- **Por habitante**: SINIM divide el ingreso total por la proyección INE base Censo 2017 (`poblacion-estimada`); calza
  desde 2019 (2018 usó otra población). El Censo 2024 contó 11 % menos gente que lo proyectado: cuando el INE publique
  proyecciones comunales base 2024, revisar.
- **IPC** (`ipc-anual`): Banco Central, cuadro IPC_EMP_2023, frecuencia anual (= promedio de los 12 meses).
- **Comparación** (Viña del Mar 5109, Concepción 8101, Santiago 13101, Antofagasta 2101):
  `php artisan datos:bcn 2027 --comuna=5109` deja `bcn-2027-5109.txt`. En otras comunas los tres porcentajes de
  ingreso pueden sumar más de 100 %: se muestran por separado, nunca apilados.

**Trabajo y empresas** (`App\Support\Empleo::explorador()` junta los JSON para el explorador, en
`resources/js/datos/empleo.js`):
- `rubros-trabajadores`, `rubros-empresas`, `tamano-trabajadores` y `tamano-empresas`: tablas [21] a [24] del Reporte
  Comunal BCN (SII), una serie por territorio y año («Comuna de Valparaíso 2024», «Región de Valparaíso 2024»,
  «País 2024»), con `en_grafico` en las de la comuna. Al llegar un año nuevo, sumar sus tres series (y, si se quiere,
  quitar las del más viejo): un test comprueba que cada año sume lo de `trabajadores-total` y `empresas-total`.
- Las proporciones y «pesa más que en el país» las calcula el navegador (`participaciones`, `pesaMas` en `cuentas.js`)
  y la página lo declara; «Sin información» no entra en «pesa más».

## Calendario por fuente

| Fuente | Indicadores | Cuándo se actualiza | Cómo |
|---|---|---|---|
| BCN, Reporte Comunal | casi todos (censo, CASEN, SII, SINIM, Mineduc, DEIS, CEAD, Servel) | una vez al año (~julio) | `php artisan datos:bcn 2027` y comparar |
| INE, Censo | población | cada 7-10 años (próximo: ¿2031?) | BCN o INE |
| CASEN (MDSF) | pobreza | cada 2-3 años; la comunal sale ~1 año después | BCN, Observatorio Social |
| INE, Encuesta Nacional de Empleo | desocupación | trimestral; se usa oct.-dic. (sale a fines de enero) | Banco Central e INE regional (ver abajo) |
| INE, Encuesta Nacional de Empleo | `desocupacion-mensual`, `informalidad` | cada mes (último día hábil, trimestre móvil) | Banco Central e INE regional (ver abajo) |
| SII, Estadísticas de Empresas | trabajo y empresas | anual (~mayo) | BCN (reporte siguiente) |
| SINIM (SUBDERE) | municipio (montos, porcentajes, comparación, planes) | anual (~abril) | BCN o sinim.gov.cl |
| Banco Central (IPC) | `ipc-anual` | mensual; el año cierra en enero | si3.bcentral.cl, IPC_EMP_2023, frecuencia anual |
| INE, proyecciones | `poblacion-estimada` | cuando haya base 2024 comunal | ine.gob.cl |
| CEAD | seguridad | trimestral; la BCN publica el año cerrado | BCN o cead.spd.gov.cl |
| Agencia de Calidad / Mineduc | educación | anual | BCN |
| Mineduc, Datos Abiertos | `matricula` (el año en curso) | anual (~octubre, oficial al 30 de abril) | ver abajo |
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

## Cómo se actualizan el empleo, el puerto y la matrícula

- **Desocupación** (`desocupacion.json`, trimestre octubre-diciembre): región y país, del cuadro del Banco Central
  (https://si3.bcentral.cl/Siete/ES/Siete/Cuadro/CAP_EMP_REM_DEM/MN_EMP_REM_DEM13/ED_TDNRM2; se baja con `curl`
  y un user agent de navegador, el valor de «Dic.» es el trimestre oct.-dic.). Gran Valparaíso: tabla por
  provincias del boletín regional del INE de octubre-diciembre, en
  `regiones.ine.cl/documentos/default-source/region-v/estadisticas/ocupacion-y-desocupacion/boletines/{año}/`
  (el nombre del PDF cambia: en 2025 lleva `octubre---diciembre`). El INE publica la conurbación desde 2021.
- **Trimestre a trimestre** (`desocupacion-mensual`, `informalidad`): los últimos 13 trimestres móviles, para que el
  último se compare con el mismo de un año antes (el texto de la sección y un test lo suponen). Cada mes: sumar el
  trimestre nuevo al final de cada serie y quitar el primero. Región y país, del mismo cuadro del Banco Central (el mes
  es el último del trimestre: «Oct.2026» = ago.-oct.); Gran Valparaíso, fila «Conurbación Gran Valparaíso» del anexo
  por provincias del boletín regional de ese trimestre; informalidad de la región, tabla «Tasa de ocupación informal»
  del mismo boletín. Los nombres de los PDF no siguen una regla (nov.-ene. 2026 quedó como
  `noviembre---enero-2025` en la carpeta 2026): revisar que la edición y el trimestre de la portada sean los que
  corresponden. La informalidad del país sale por trimestre calendario, por eso no va.
- **Puerto** (`puerto-toneladas.json`, miles de toneladas): hasta 2022, Plan Maestro 2023 de EPV (cuadro 1.7);
  desde 2023, el balance anual de cada enero.
- **Matrícula** (`matricula.json`): la BCN trae el año anterior; el del año en curso sale del «Resumen de matrícula
  por establecimiento» de datosabiertos.mineduc.cl (un `.rar` con un CSV). Sumar `MAT_TOTAL` de la comuna
  (`COD_COM_RBD` 5101, `ESTADO_ESTAB` 1) por `COD_DEPE2`: 2 particular subvencionado, 3 particular pagado,
  4 administración delegada, 5 Servicio Local. Con el CSV de 2025 da exacto lo de la BCN.

## Pendiente

1. **Contenedores (TEU)**: el cuadro 1.8 del Plan Maestro 2023 está corrido un año desde 2014 (sus variaciones lo
   delatan). Hace falta la Memoria EPV 2018 o 2020 para confirmar las cifras antes de publicarlas.
2. **Cruceros** (recaladas y pasajeros por temporada): la Memoria EPV 2016 solo confirma 2015-16 (44 recaladas,
   118 mil visitantes) y la prensa no calza entre sí. Hacen falta las memorias de EPV o el Boletín Estadístico
   Marítimo de DIRECTEMAR.
