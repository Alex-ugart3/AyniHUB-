<?php


return [
    
    'uploads_path' => public_path('uploads/products'),

    // QR de Yape de los productores (imagen que el comprador escanea para pagar)
    'yape_uploads_path' => public_path('uploads/yape'),

   
    'max_images'   => 4,
    'max_image_kb' => 2048,

    'force_https'  => (bool) env('FORCE_HTTPS', false),

    
    'map_bounds'   => ['lat' => [-13.46, -13.33], 'lng' => [-72.13, -71.96]],

    
    'map_center'   => ['lat' => -13.3939, 'lng' => -72.0466],
];
