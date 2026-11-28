<?php

// Mapa «¿De quién es el borde?» en /cuidemoselpaseo/mapa: una ficha por zona, en el orden del recorrido
// (del Muelle Barón a Caleta Portales). Las geometrías están en paseo-mapa.geojson, con el mismo 'id'.
//
// - punto: [lat, lon] del número de la parada en el mapa (dentro de la zona).
// - grupo: quién es dueño del terreno → color en el mapa (epv | fisco | nadie | referencia).
// - certeza: documento (lo dice un documento oficial: borde continuo), deduccion (lo deducimos de los documentos:
//   borde punteado) o sin_info (no hay documentos: gris).
// - Textos con [[id|texto]] para el glosario y **texto** para negrita (PaseoGlosario::marcar).
// - fuentes: 'doc' = id en paseo-documentos.php (con 'pagina' y, si es un anexo, 'archivo'); o 'url' externa.
//   'cita' es textual; 'nota' describe la fuente cuando no hay cita.
//
// Geometrías: de OpenStreetMap (© colaboradores de OpenStreetMap, ODbL), salvo 'franja-1' y 'portales', calcadas
// del mapa del Ord. N° 4614 georreferenciado con la Tornamesa y los dos muelles de Portales (error de unos 7 m).

$mercurio = 'https://www.mercuriovalpo.cl/impresa/2025/01/05/full/cuerpo-principal/8';
$mundoMaritimo = 'https://www.mundomaritimo.cl/noticias/editor/1982';

return [
    'zonas' => [
        [
            'id' => 'pano-baron',
            'punto' => [-33.04315, -71.6095], // dónde va el número de la parada
            'nombre' => 'Parque Barón',
            'corto' => 'Terreno de la Empresa Portuaria, cuidado por el SERVIU',
            'grupo' => 'epv',
            'certeza' => 'documento',
            'dueno' => 'La [[epv|Empresa Portuaria Valparaíso (EPV)]]. Es [[recinto-portuario|recinto portuario]] y lo sigue siendo.',
            'decide' => 'El [[comite-gestion|Comité de Gestión]] del [[convenio-marco|convenio]] de 2019, con representantes de la EPV, del MINVU y de la Presidencia.',
            'cuida' => 'El [[serviu|SERVIU]], a su costo, desde la entrega del terreno en abril de 2021.',
            'no_sabemos' => 'Quién administrará el parque cuando abra y con qué presupuesto: entre los documentos no hay un [[modelo-gestion|modelo de gestión]].',
            'texto' => 'El [[pano-baron|Paño Barón]] mide unas 11,8 hectáreas, de la avenida Francia a la avenida Argentina. Su borde exacto está en el plano del Anexo 1 del convenio; aquí se dibuja el contorno de la obra.',
            'trazado' => 'Contorno aproximado: el de la obra del parque en OpenStreetMap.',
            'fuentes' => [
                ['doc' => 'convenio', 'pagina' => 7, 'cita' => 'A contar de la entrega del terreno, SERVIU, deberá asumir el cuidado, mantenimiento y seguridad del Paño Barón a su propio costo, y disponer de los cierres perimetrales que procedan.'],
                ['doc' => 'acta-entrega', 'pagina' => 1, 'cita' => 'A contar de esta fecha SERVIU será responsable del cuidado, mantención y seguridad del Área ya referida, de acuerdo con los términos definidos en el Convenio de Colaboración antes mencionado.'],
                ['doc' => 'convenio', 'archivo' => 'parque_baron/convenio/Anexo_1 Plano.pdf', 'nota' => 'Anexo 1 del convenio: plano del polígono, 11,8 ha'],
            ],
        ],
        [
            'id' => 'muelle-baron',
            'punto' => [-33.04071, -71.6083], // dónde va el número de la parada
            'nombre' => 'Muelle Barón',
            'corto' => 'De la Empresa Portuaria, fuera del convenio del parque',
            'grupo' => 'epv',
            'certeza' => 'deduccion',
            'dueno' => 'La EPV, por lo que muestran sus planos: figura como cliente de la luz y el agua del muelle.',
            'decide' => 'La EPV. El muelle no está dentro del [[poligono|polígono]] del convenio; en 2023 el Comité conversó sumarlo.',
            'cuida' => 'Los documentos no lo dicen.',
            'no_sabemos' => 'Quién lo mantiene hoy y si se sumará al parque.',
            'texto' => 'En el acta de entrega del parque, los locatarios náuticos quedaron a la espera de trasladarse al Muelle Barón.',
            'trazado' => 'Contorno del muelle en OpenStreetMap.',
            'fuentes' => [
                ['doc' => 'acta-13', 'pagina' => 1, 'cita' => 'Se esboza la idea de incorporar el muelle al polígono de intervención. Se buscará la figura que convenga a todas las partes.'],
                ['doc' => 'acta-entrega', 'archivo' => 'parque_baron/convenio/Anexo 5 VAP-3-2102.pdf', 'nota' => 'Anexo 5 del acta de entrega: plano de la EPV con la luz y el agua del muelle a su nombre'],
            ],
        ],
        [
            'id' => 'paseo-parque',
            'punto' => [-33.04185, -71.6072], // dónde va el número de la parada
            'nombre' => 'Paseo costero del parque',
            'corto' => 'De la Rotonda al Muelle Barón: lo cuida el SERVIU',
            'grupo' => 'epv',
            'certeza' => 'documento',
            'dueno' => 'La EPV, como todo el parque.',
            'decide' => 'El Comité de Gestión del parque.',
            'cuida' => '**El SERVIU, desde el 13 de abril de 2021.** El acta de entrega incluye este paseo costero y su muro de protección.',
            'no_sabemos' => null,
            'texto' => 'Es la prueba de que el sistema del parque **ya cuida un paseo frente al mar**, con su muro de defensa, justo antes de donde sigue el Paseo Wheelwright.',
            'trazado' => 'Línea del «Paseo Muelle Barón» en OpenStreetMap.',
            'fuentes' => [
                ['doc' => 'acta-entrega', 'pagina' => 2, 'cita' => 'Paseo costero que va desde la Rotonda hasta el Muelle Barón.'],
                ['doc' => 'acta-entrega', 'pagina' => 2, 'cita' => 'Muro de protección costera desde la Rotonda hasta el Muelle Barón.'],
            ],
        ],
        [
            'id' => 'rotonda',
            'punto' => [-33.04182, -71.606], // dónde va el número de la parada
            'nombre' => 'La Rotonda',
            'corto' => 'Junto a la estación Barón: su administración está en discusión',
            'grupo' => 'epv',
            'certeza' => 'documento',
            'dueno' => 'La EPV: es parte del parque.',
            'decide' => 'En discusión. En junio de 2026 el Comité acordó preparar un convenio entre la EPV, el SERVIU, la SEREMI y el Municipio para administrarla.',
            'cuida' => 'Si la administra el Municipio, sería **solo aseo y seguridad**, «sin inversión y presupuesto de su parte».',
            'no_sabemos' => 'Si ese convenio ya se firmó.',
            'texto' => 'Es la entrada en vehículo al parque, al lado de la estación Barón del tren. La primera etapa del parque incluye la Rotonda, la «conexión con Paseo Wheelwright» y el acceso al muelle.',
            'trazado' => 'Contorno aproximado: el anillo de la avenida Bicentenario en OpenStreetMap.',
            'fuentes' => [
                ['doc' => 'acta-2026', 'pagina' => 3, 'cita' => 'Se deja establecido que la administración de la rotonda por parte del Municipio no implicaría inversión y presupuesto de su parte. Solo sería Gestión (incluye Aseo y Seguridad Ciudadana).'],
                ['doc' => 'acta-16', 'pagina' => 2, 'cita' => 'Se tiene contemplado entregar una primera etapa al fin del primer semestre del 2025, la que contiene el sector rotonda, conexión con Paseo Wheelrigth y acceso a muelle.'],
            ],
        ],
        [
            'id' => 'rotonda-tornamesa',
            'punto' => [-33.03853, -71.6045], // dónde va el número de la parada
            'nombre' => 'Entre la Rotonda y la Tornamesa',
            'corto' => 'No sabemos de quién es',
            'grupo' => 'nadie',
            'certeza' => 'sin_info',
            'dueno' => 'No lo sabemos.',
            'decide' => 'No lo sabemos.',
            'cuida' => 'No lo sabemos.',
            'no_sabemos' => 'Todo. Ningún documento que tenemos asigna este tramo: el mapa de Bienes Nacionales empieza en la Tornamesa y el convenio del parque llega hasta la Rotonda. Lo estamos preguntando por Transparencia.',
            'texto' => 'Es el tramo del Paseo que une el parque con la Tornamesa, por el borde del antiguo patio del ferrocarril. El acta del Comité lo llama «conexión con Paseo Wheelwright».',
            'trazado' => 'Tramo del Paseo Wheelwright en OpenStreetMap, entre el paseo del parque y la Tornamesa.',
            'fuentes' => [
                ['doc' => 'ord-4614', 'pagina' => 3, 'nota' => 'El mapa de Bienes Nacionales no cubre este tramo'],
                ['doc' => 'acta-16', 'pagina' => 2, 'nota' => 'La «conexión con Paseo Wheelwright» es parte de la primera etapa del parque'],
            ],
        ],
        [
            'id' => 'tornamesa',
            'punto' => [-33.03745, -71.6026], // dónde va el número de la parada
            'nombre' => 'La Tornamesa',
            'corto' => 'Donde empieza el mapa de Bienes Nacionales',
            'grupo' => 'referencia',
            'certeza' => 'sin_info',
            'dueno' => 'No tenemos documentos sobre de quién es.',
            'decide' => null,
            'cuida' => null,
            'no_sabemos' => null,
            'texto' => 'La antigua casa de máquinas del ferrocarril, con la plataforma giratoria para dar vuelta las locomotoras. **Aquí empieza la franja que el mapa de Bienes Nacionales marca como concesión marítima**, y aquí terminaba el proyecto del Paseo de la [[dop|DOP]]: «Construcción paseo costero entre Caleta Portales y Tornamesa».',
            'trazado' => 'Edificio de la casa de máquinas en OpenStreetMap.',
            'fuentes' => [
                ['doc' => 'ord-4614', 'pagina' => 3, 'nota' => 'Mapa de concesiones marítimas: la franja roja parte aquí'],
                ['doc' => 'as-built', 'cita' => 'Construcción paseo costero entre Caleta Portales y Tornamesa (Wheelwright).'],
            ],
        ],
        [
            'id' => 'franja-1',
            'punto' => [-33.03501, -71.5985], // dónde va el número de la parada
            'nombre' => 'El Paseo Wheelwright: terreno de playa fiscal',
            'corto' => 'Del Fisco; su uso lo entrega la Subsecretaría para las FF.AA.',
            'grupo' => 'fisco',
            'certeza' => 'documento',
            'dueno' => 'El [[fisco|Fisco]]. Es [[terreno-playa|terreno de playa]] dentro de la faja de 80 metros: **no se puede vender**.',
            'decide' => 'La [[subsecretaria-ffaa|Subsecretaría para las Fuerzas Armadas]], que entrega su uso mediante [[concesion-maritima|concesiones marítimas]]. El mapa la marca como concesión, pero la carta no dice a nombre de quién.',
            'cuida' => 'El Municipio, bajo [[tuicion|tuición]] municipal según la DOP en enero de 2025. Lo construyó y lo ha reparado el MOP, por medio de la [[dop|DOP]].',
            'no_sabemos' => 'El titular de la concesión, su fecha y su plazo. En 2004 la EPV acordó pedir este sector en [[comodato|comodato]] por 90 años; no sabemos si lo obtuvo.',
            'texto' => 'Lo que encontramos en la respuesta de Bienes Nacionales: en su mapa, la franja del Paseo y el terreno 1 son **un solo polígono**. La primera inscripción de la carta, la N° 1453 de 1963, describe «terrenos de playa ocupados por el Balneario Municipal Los Placeres y por la caleta de pescadores Portales», de 23.733 m², que deslindan al norte con el océano y al sur con la línea del ferrocarril. Medida sobre el mapa, la franja tiene unos 21.600 m². Al margen de esa inscripción hay una nota de 1965: «Inscrita una concesión a favor del Club de Pesca y Caza de Valparaíso» (lectura nuestra del manuscrito). Que la franja sea esa inscripción es una deducción: la carta no dice qué número corresponde a cada una.',
            'trazado' => 'Calcado del mapa del Ord. N° 4614 (página 3).',
            'fuentes' => [
                ['doc' => 'ord-4614', 'pagina' => 1, 'cita' => 'Con todo no podrán enajenarse a ningún título los terrenos de playa fiscales, dentro de una faja de 80 metros de ancho medidos desde la línea de más alta marea de la costa del litoral, los cuales sólo serán susceptibles de actos de administración por parte de la citada Subsecretaría del Ministerio de Defensa Nacional…'],
                ['doc' => 'ord-4614', 'pagina' => 4, 'cita' => 'El Fisco es dueño de unos terrenos de playa ocupados por el Balneario Municipal Los Placeres y por la caleta de pescadores Portales de esta comuna, con una superficie de veintitrés mil setecientos treinta y tres metros cuadrados…'],
                ['doc' => 'ord-4614', 'pagina' => 4, 'nota' => 'Nota al margen de la inscripción N° 1453 de 1963: concesión de 1965 a favor del Club de Pesca y Caza de Valparaíso'],
                ['url' => $mercurio, 'nota' => 'El Mercurio de Valparaíso, 5 de enero de 2025: la DOP dice que el Paseo está bajo tuición municipal'],
                ['url' => $mundoMaritimo, 'nota' => 'MundoMarítimo, 13 de agosto de 2004: la EPV acuerda pedir el Paseo en comodato'],
            ],
        ],
        [
            'id' => 'portales',
            'punto' => [-33.03231, -71.5915], // dónde va el número de la parada
            'nombre' => 'Terrenos fiscales de Caleta Portales',
            'corto' => 'Terrenos 2, 3 y 4 del mapa: del Fisco',
            'grupo' => 'fisco',
            'certeza' => 'documento',
            'dueno' => 'El Fisco. La carta trae otras tres [[inscripcion-dominio|inscripciones]] en el [[conservador|Conservador]]: la N° 1328 de 1963, sector oriente de Caleta Portales (5.926 m²); la N° 1596 de 1911, una propiedad «frente al Matadero, en la Población Portales» (5.471 m²), y la N° 2840 de 2003, Caleta Portales y Parque Costero Juan de Saavedra (2.607 m²).',
            'decide' => 'La Subsecretaría para las Fuerzas Armadas, según la carta de Bienes Nacionales.',
            'cuida' => 'Los documentos no lo dicen.',
            'no_sabemos' => 'Qué número del mapa corresponde a cada inscripción: la carta no lo dice, y los deslindes de las inscripciones no calzan del todo con el orden del mapa.',
            'texto' => 'El terreno 4 queda rodeado por el 3. La inscripción de 2003 se hizo según el [[dl-1939|DL 1.939]].',
            'trazado' => 'Calcado del mapa del Ord. N° 4614 (página 3).',
            'fuentes' => [
                ['doc' => 'ord-4614', 'pagina' => 1, 'cita' => 'Se adjunta gráfica que identifica propiedades fiscales en el sector consultado, y cuya administración recae sobre la actual Subsecretaría para las Fuerzas Armadas…'],
                ['doc' => 'ord-4614', 'pagina' => 7, 'nota' => 'Inscripción N° 1328 de 1963: sector oriente de Caleta Portales'],
                ['doc' => 'ord-4614', 'pagina' => 9, 'nota' => 'Inscripción N° 1596 de 1911: Población Portales'],
                ['doc' => 'ord-4614', 'pagina' => 12, 'cita' => 'El FISCO DE CHILE, de este domicilio, es dueño de un terreno situado en el lugar de Caleta Portales y Parque Costero Juan de Saavedra…'],
            ],
        ],
    ],

    // Mapa del Ord. N° 4614 enderezado al norte (rotación de 1,2°) para superponerlo: límites [[sur, oeste], [norte, este]]
    'capa_oficial' => [
        'archivo' => 'img/ord-4614-mapa-geo.webp',
        'limites' => [[-33.038888, -71.603351], [-33.029151, -71.58716]],
    ],

    // Vista inicial: todo el borde, del Parque Barón a Caleta Portales
    'vista' => [[-33.0445, -71.6125], [-33.0290, -71.5875]],
];
