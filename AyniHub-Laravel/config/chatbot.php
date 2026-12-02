<?php


return [
    'intents' => [
        'saludo' => [
            'keywords' => ['hola', 'buenas', 'buenos dias', 'buenas tardes', 'buenas noches', 'hello', 'allillanchu', 'rimaykullayki', 'napaykullayki'],
            'es' => '¡Hola! Soy el asistente de AyniHub. Puedo ayudarte con precios, cómo comprar, cómo vender, pagos y entregas. ¿Qué necesitas?',
            'qu' => '¡Allillanchu! Ñuqa AyniHub yanapaqniyki kani. Chaninkunata, imayna rantikuyta, imayna rantichiyta, qullqi quyta apaykachayta ima willayman. ¿Imatataq munanki?',
        ],
        'comprar' => [
            'keywords' => ['comprar', 'compro', 'pedido', 'pedir', 'ordenar', 'quiero', 'adquirir', 'rantiy', 'rantikuy', 'mañakuy', 'manakuy'],
            'es' => "Para comprar: 1) Regístrate como Comprador o ingresa. 2) Ve al Catálogo, abre el producto y pulsa «Pedir». 3) Elige cantidad, forma de entrega (recojo o envío), fecha y método de pago, y confirma. Luego sigues tu pedido en «Mis pedidos» y el productor lo confirma.",
            'qu' => "Rantikunaykipaq: 1) Rantiq kayniykiwan yaykuy. 2) Qhatupi ruwasqapa «Mañay» nisqata ñit'iy. 3) Hayk'ata munasqaykita akllay, chaymanta takyachiy. «Mañasqaykuna»pi qhawayta atinki.",
        ],
        'precios' => [
            'keywords' => ['precio', 'precios', 'cuanto', 'cuesta', 'costo', 'vale', 'barato', 'chanin', 'hayk\'a', 'haykap', 'haykaq'],
            'es' => 'Estos son algunos precios actuales del catálogo:',
            'qu' => 'Kaymi qhatupi kunan chaninkuna:',
            'with_products' => true,
        ],
        'registro' => [
            'keywords' => ['registrar', 'registro', 'registrarme', 'crear cuenta', 'cuenta', 'inscribir', 'unirme', 'qillqakuy'],
            'es' => 'Para crear tu cuenta ve a «Registrarse», escribe tu nombre, tu correo o celular y una contraseña de 8 o más caracteres con letras y números. Elige si eres Comprador o Productor.',
            'qu' => '«Qillqakuy»man riy, sutiykita, correoykita otaq celularniykita, 8 hina aswan chaskiq contraseñata qillqay. Rantiq otaq Ruraq kasqaykita akllay.',
        ],
        'roles' => [
            'keywords' => ['rol', 'roles', 'gestor', 'tipo de usuario', 'ingresar', 'login', 'entrar', 'iniciar sesion', 'yaykuy'],
            'es' => 'Hay 3 tipos de usuario: Comprador (compra y sigue sus pedidos), Productor (publica productos y gestiona los pedidos que recibe) y Gestor (administra toda la plataforma). Al ingresar, elige tu rol.',
            'qu' => 'Kimsa laya ruraqkuna kan: Rantiq (rantin), Ruraq (ruwasqanta churan) y Pusaq (llapan llamk\'ayta qhawan). Yaykuspa rolniykita akllay.',
        ],
        'pago' => [
            'keywords' => ['pago', 'pagar', 'yape', 'plin', 'efectivo', 'transferencia', 'qullqi', 'khullqi'],
            'es' => 'Los pagos se coordinan directamente con el productor, por Yape, Plin o efectivo al recibir. AyniHub no cobra comisión a intermediarios.',
            'qu' => 'Qullqi quyta ruraqwan rimanakuspa ruwanki: Yape, Plin otaq chaskispa efectivo. AyniHub manam chawpi runakunaman qullqita mañanchu.',
        ],
        'entrega' => [
            'keywords' => ['entrega', 'entregar', 'envio', 'enviar', 'delivery', 'recoger', 'recojo', 'recibir', 'apachiy'],
            'es' => 'La entrega se acuerda con el productor: puedes recoger en la feria dominical o en su punto de acopio en Chinchero. El estado del pedido cambia de Pendiente a Confirmado, Enviado y Entregado.',
            'qu' => 'Apachiyta ruraqwan rimanakuspa ruwanki: domingo qhatupi otaq Chinchero huñuna wasipi chaskiyta atinki. Mañakuy kayna kanqa: Suyashan, Takyachisqa, Apachisqa, Chayasqa.',
        ],
        'ubicacion' => [
            'keywords' => ['donde', 'ubicacion', 'ubicados', 'feria', 'chinchero', 'direccion', 'llegar', 'cusco', 'maypi'],
            'es' => 'Nuestros productores están en Chinchero, Urubamba, Cusco. La feria dominical de Chinchero es el punto de encuentro principal; cada producto indica su lugar de entrega.',
            'qu' => 'Ruraqkuna Chinchero llaqtapi kanku, Urubamba, Cusco. Domingo qhatu Chincheropi aswan tinkuna kachkan; sapa ruwasqapi maypi chaskinaykita willan.',
        ],
        'quinua' => [
            'keywords' => ['quinua', 'kinuwa', 'quinoa', 'granos', 'proteina', 'nutritiva', 'beneficios', 'cocinar', 'preparar'],
            'es' => 'La quinua es un grano andino muy nutritivo: aporta proteína de buena calidad y todos los aminoácidos esenciales. Para prepararla, enjuágala bien y cocina 1 taza de quinua con 2 tazas de agua unos 15 minutos. Vendemos presentaciones de 1 kg y de 5 kilos.',
            'qu' => 'Kinuwaqa Anti sara mikhuy, mana pisi kallpachiq. Wayk\'unaykipaq allinta mayllay, 1 taza kinuwata 2 taza yakuwan 15 minututa wayk\'uy. 1 kilo, 5 kilo ima rantikun.',
            'with_products' => true,
        ],
        'vender' => [
            'keywords' => ['vender', 'venta', 'publicar', 'agregar producto', 'subir producto', 'soy productor', 'ofrecer', 'ruraq', 'ruranaypaq'],
            'es' => 'Si eres productor: ingresa con tu rol Productor, ve al Catálogo y pulsa «+ Agregar producto». Completa nombre, precio, unidad, sube tus fotos (hasta 4) y señala en el mapa dónde entregas. Podrás editar o eliminar solo tus productos.',
            'qu' => 'Ruraq kaspaqa: Ruraq rolwan yaykuy, Qhatuman riy, «+ Ruraqta yapay» nisqata ñit\'iy. Sutita, chanintawan, tupuyta qillqay, rikch’akunata apachiy, mapapipas maypi kasqanta rikuchiy.',
        ],
        'estado' => [
            'keywords' => ['estado', 'seguimiento', 'mis pedidos', 'cancelar', 'cancelo', 'donde esta mi pedido', 'rastrear'],
            'es' => 'Entra a «Mis pedidos» (o Panel) para ver el estado de tus pedidos. Como comprador puedes cancelar un pedido mientras esté Pendiente.',
            'qu' => '«Mañasqaykuna» nisqaman yaykuspa mañakuyniykikunaq imayna kasqanta qhawanki. Rantiq kaspa, Suyashan kachkaptin qichuyta atinki.',
        ],
        'idioma' => [
            'keywords' => ['idioma', 'quechua', 'runasimi', 'espanol', 'lenguaje', 'traducir', 'simi'],
            'es' => 'AyniHub está en español y quechua. Cambia el idioma con los botones ES / QU de la parte superior.',
            'qu' => 'AyniHub Runasimipi, Castellanupipas kan. ES / QU botonkunawan simita tikray.',
        ],
        'seguridad' => [
            'keywords' => ['seguro', 'seguridad', 'datos', 'contrasena', 'password', 'privacidad', 'hackear', 'confiable'],
            'es' => 'Tus datos están protegidos: las contraseñas se guardan cifradas, hay protección contra ataques comunes y cada usuario solo ve la información que le corresponde.',
            'qu' => 'Willayniykikuna waqaychasqa: contraseñakuna pakasqa waqaychasqa kan, mana allin ruraykunamanta harkasqa, sapa runa kikinpa willayninta qhawan.',
        ],
        'ayuda' => [
            'keywords' => ['ayuda', 'ayudar', 'soporte', 'contacto', 'problema', 'error', 'yanapay', 'que puedes hacer'],
            'es' => 'Puedo explicarte: precios, cómo comprar, cómo vender, pagos, entregas, ubicación, roles de usuario y datos sobre la quinua. Escribe tu pregunta o usa los botones de abajo.',
            'qu' => 'Willayman: chaninkuna, imayna rantikuy, imayna rantichiy, qullqi quy, apachiy, maypi kasqan, ruraq rolkuna, kinuwamanta. Tapuyniykita qillqay.',
        ],
        'gracias' => [
            'keywords' => ['gracias', 'chau', 'adios', 'hasta luego', 'ok gracias', 'sulpayki', 'tupananchiskama'],
            'es' => '¡Con gusto! Si necesitas algo más, aquí estaré. ¡Ayni!',
            'qu' => '¡Allinmi! Wakin yanapayta munaspa, kaypi kachkani. ¡Ayni!',
        ],
    ],

    'fallback' => [
        'es' => 'No estoy seguro de haber entendido. Puedo ayudarte con precios, cómo comprar, cómo vender, pagos, entregas, ubicación y la quinua. Prueba con una de las opciones de abajo.',
        'qu' => 'Mana allintachu entendini. Chaninkunamanta, rantikuymanta, rantichiymanta, qullqi quymanta, apachiymanta, kinuwamantawan yanapayman. Kay botonkunamanta akllay.',
    ],

    // Botones de respuesta rápida que se muestran en el chat.
    'suggestions' => [
        'es' => ['Precios de los productos', '¿Cómo compro?', '¿Cómo vendo mis productos?', '¿Cómo pago?', '¿Dónde están?'],
        'qu' => ['Kinuwaq chanin', '¿Imaynata rantikuni?', '¿Imaynata rantichini?', '¿Imaynata qullqi quni?', '¿Maypi kankichik?'],
    ],

    
    'stopwords' => ['como', 'cual', 'cuales', 'cuanto', 'cuesta', 'precio', 'precios', 'que', 'tienen', 'tienes', 'hay', 'para', 'por', 'con', 'los', 'las', 'del', 'una', 'uno', 'quiero', 'comprar', 'vender', 'donde', 'esta', 'estan', 'mis', 'sus', 'tus', 'mas', 'sobre', 'favor', 'dime', 'necesito', 'vale', 'costo', 'kilo', 'kilos'],
];
