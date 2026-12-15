// Multi-language support (EN default, DE, ES, RU) with crisp SVG flags in header

export const SUPPORTED_LANGS = ['en', 'de', 'es', 'ru'];

const FLAGS = {
  en: '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="12" fill="#012169"/><path d="M0 0L18 12M18 0L0 12" stroke="#fff" stroke-width="2"/><path d="M0 0L18 12M18 0L0 12" stroke="#C8102E" stroke-width="1"/><path d="M9 0V12M0 6H18" stroke="#fff" stroke-width="3.2"/><path d="M9 0V12M0 6H18" stroke="#C8102E" stroke-width="1.8"/></svg>',
  de: '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="4" y="0" fill="#111"/><rect width="18" height="4" y="4" fill="#DD0000"/><rect width="18" height="4" y="8" fill="#FFCE00"/></svg>',
  es: '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="3" y="0" fill="#AA151B"/><rect width="18" height="6" y="3" fill="#F1BF00"/><rect width="18" height="3" y="9" fill="#AA151B"/></svg>',
  ru: '<svg width="18" height="12" viewBox="0 0 18 12" aria-hidden="true"><rect width="18" height="4" y="0" fill="#fff"/><rect width="18" height="4" y="4" fill="#0039A6"/><rect width="18" height="4" y="8" fill="#D52B1E"/></svg>'
};

const TEXT_MAP = {
  de: {
    // Nav & shared
    'Home': 'Startseite',
    'Stay': 'Villen',
    'Experiences': 'Erlebnisse',
    'Cabana': 'Cabana',
    'Dining': 'Kulinarik',
    'Explore': 'Entdecken',
    'Gallery': 'Galerie',
    'Book Your Stay': 'Aufenthalt buchen',
    'Menu': 'Menü',
    'View Villas': 'Villen ansehen',
    'Check-in': 'Anreise',
    'Check-out': 'Abreise',
    'Villa': 'Villa',
    'Check Availability': 'Verfügbarkeit prüfen',
    'Villa Details': 'Villa-Details',
    'Explore': 'Entdecken',
    'Guide': 'Reiseführer',

    // Home
    'A Stay Near the Heart of Sigiriya': 'Ein Aufenthalt im Herzen von Sigiriya',
    'Two private villas in Kalapuraya with Sri Lankan cookery and safari arrangements.': 'Zwei private Villen in Kalapuraya mit sri-lankischen Kochvorführungen und Safari-Arrangements.',
    'Two Private Villas in Kalapuraya': 'Zwei private Villen in Kalapuraya',
    'Each villa is reserved separately as its own quiet accommodation, with garden access and personal support from your hosts.': 'Jede Villa wird separat als eigene ruhige Unterkunft gebucht – mit Gartenzugang und persönlicher Betreuung durch Ihre Gastgeber.',
    'Air-conditioned and soundproofed private villa with an extra-long double bed, hot-shower bathroom, free WiFi, and a garden-view veranda.': 'Klimatisierte und schallisolierte Privatvilla mit extra langem Doppelbett, Bad mit Warmwasserdusche, kostenlosem WLAN und Veranda mit Gartenblick.',
    'Our second standalone villa, featuring air conditioning, soundproofing, extra-long double bed, private bathroom, and garden-view veranda.': 'Unsere zweite freistehende Villa mit Klimaanlage, Schallisolierung, extra langem Doppelbett, eigenem Bad und Veranda mit Gartenblick.',
    'Bed & comfort': 'Bett & Komfort',
    'Extra-long double bed, A/C, soundproofing': 'Extra langes Doppelbett, Klimaanlage, Schallschutz',
    'Amenities': 'Ausstattung',
    'Private bathroom, free WiFi, veranda, fridge, kettle': 'Eigenes Bad, kostenloses WLAN, Veranda, Kühlschrank, Wasserkocher',
    'A Taste of Sri Lanka': 'Ein Geschmack von Sri Lanka',
    'Home-prepared meals and traditional Sri Lankan cookery demonstrations hosted right at the property.': 'Hausgemachte Mahlzeiten und traditionelle sri-lankische Kochvorführungen direkt auf dem Grundstück.',
    'Request breakfast, lunch, dinner, or a cookery demonstration when submitting your stay enquiry.': 'Fordern Sie Frühstück, Mittagessen, Abendessen oder eine Kochvorführung direkt bei Ihrer Buchungsanfrage an.',
    'Dining Options': 'Speiseoptionen',
    'All Experiences': 'Alle Erlebnisse',
    'Meals prepared by prior arrangement · dietary needs noted at booking': 'Mahlzeiten nach vorheriger Absprache · Ernährungswünsche bei Buchung angeben',
    'More Than a Stay': 'Mehr als nur ein Aufenthalt',
    'Every experience is requested alongside your villa booking and confirmed directly by the property team.': 'Jedes Erlebnis wird zusammen mit Ihrer Villabuchung angefragt und direkt vom Team bestätigt.',
    'Sri Lankan Cookery Demonstration': 'Sri-lankische Kochvorführung',
    'Hosted at the property. Learn about traditional ingredients, spice preparation, and local cooking methods.': 'Direkt auf dem Grundstück. Entdecken Sie traditionelle Zutaten, Gewürzzubereitung und lokale Kochkunst.',
    'Safari Arrangements': 'Safari-Arrangements',
    'Coordinate jeep transport and regional wildlife safari arrangements to suit your travel dates.': 'Wir koordinieren Jeep-Transfers und regionale Wildtier-Safaris passend zu Ihren Reisedaten.',
    'Outdoor Cabana': 'Garten-Cabana',
    'A shaded garden pavilion where staying guests can read, rest between excursions, and enjoy the quiet surroundings.': 'Ein schattiger Gartenpavillon zum Lesen, Ausruhen zwischen Ausflügen und Genießen der ruhigen Umgebung.',
    'Explore Sigiriya': 'Sigiriya entdecken',
    'Beyond Lion Rock, quiet lakes, temple viewpoints, and ancient stone walls reward an unhurried stay.': 'Abseits des Löwenfelsens laden ruhige Seen, Tempelaussichtspunkte und antike Steinmauern zum Verweilen ein.',
    'Sigiriya Rock Fortress': 'Felsenfestung Sigiriya',
    'Ancient water gardens, frescoes, and the 5th-century summit citadel rising above the surrounding forest.': 'Antike Wassergärten, Fresken und die Zitadelle aus dem 5. Jahrhundert hoch über dem Dschungel.',
    'Pidurangala Rock': 'Pidurangala-Felsen',
    'Neighbouring temple climb prized at sunrise and sunset for its direct view facing Sigiriya Rock Fortress.': 'Benachbarter Tempelfelsen, beliebt bei Sonnenauf- und -untergang für den direkten Blick auf Sigiriya.',
    'Mapagala & Kayam Wewa': 'Mapagala & Kayam Wewa',
    'Quiet stone walls, sunset viewpoints, and still village tanks away from the busiest trails.': 'Ruhige Steinmauern, Sonnenuntergangs-Aussichtspunkte und stille Seen abseits der Hauptwege.',
    'Words from Our Guests': 'Stimmen unserer Gäste',
    'Rated 4.9 out of 5 on Google, based on 30 reviews (snapshot checked December 2026).': 'Bewertet mit 4,9 von 5 auf Google, basierend auf 30 Bewertungen (Stand Dezember 2026).',
    'View live Google Maps listing': 'Google-Maps-Eintrag ansehen',
    'Plan your stay in Sigiriya': 'Planen Sie Ihren Aufenthalt in Sigiriya',
    'Submit a direct booking request for Villa 01 or Villa 02 and include any meal, cookery, or safari requests in one step.': 'Senden Sie eine direkte Buchungsanfrage für Villa 01 oder Villa 02 inklusive Mahlzeiten-, Koch- oder Safariwünschen.',
    'Browse Gallery': 'Galerie ansehen',
    'Direct Contact & Location': 'Direktkontakt & Lage',
    'Property': 'Unterkunft',
    'Address': 'Adresse',
    'Check-in / out': 'Check-in / out',
    'Check-in from 12:00 PM · Check-out 6:00 AM – 11:00 AM': 'Check-in ab 12:00 Uhr · Check-out 06:00 – 11:00 Uhr',
    'Phone': 'Telefon',
    'Directions': 'Anfahrt',
    'Open Google Maps listing': 'In Google Maps öffnen',

    // Subpage Heroes & Sections
    'Our Two Villas in Sigiriya': 'Unsere zwei Villen in Sigiriya',
    'Choose between two individual private villas at Sigiriya’s Heaven Villa, each reserved separately for your stay.': 'Wählen Sie zwischen zwei individuellen Privatvillen im Sigiriya’s Heaven Villa, die jeweils separat gebucht werden.',
    'Experiences at the Villa': 'Erlebnisse in der Villa',
    'Cookery demonstrations, safari arrangements, and the outdoor cabana — requested with your stay and confirmed by your host.': 'Kochvorführungen, Safari-Arrangements und die Garten-Cabana – einfach mit Ihrer Buchung anfragen.',
    'Request Cookery Demonstration': 'Kochvorführung anfragen',
    'Request a Safari': 'Safari anfragen',
    'Plan Your Stay': 'Aufenthalt planen',
    'Outdoor Cabana & Restaurant': 'Garten-Cabana & Restaurant',
    'A quiet garden pavilion for staying guests, paired with flexible home-cooked meals and local restaurant options in Sigiriya.': 'Ein ruhiger Gartenpavillon für Hausgäste, kombiniert mit hausgemachten Mahlzeiten und lokalen Restaurantoptionen.',
    'The Outdoor Cabana': 'Die Garten-Cabana',
    'Dining & Sri Lankan Meals': 'Kulinarik & sri-lankische Küche',
    'Flexible meal arrangements prepared by prior request, alongside local restaurant preferences submitted during booking.': 'Flexible Mahlzeiten auf Vorbestellung sowie Restaurantwünsche direkt bei der Buchung.',
    'Meals at the Property': 'Mahlzeiten vor Ort',
    'Restaurant Selection': 'Restaurantauswahl',
    'Dining Preferences in Booking': 'Essenswünsche bei der Buchung',
    'Breakfast, Lunch & Dinner': 'Frühstück, Mittag- & Abendessen',
    'Allergies & Preferences': 'Allergien & Vorlieben',
    'Cookery Demonstration': 'Kochvorführung',
    'Neighbouring viewpoints, quiet lakes, and ancient stone sites around Sigiriya Rock Fortress reward an unhurried stay.': 'Aussichtspunkte, ruhige Seen und antike Stätten rund um den Sigiriya-Felsen lohnen einen längeren Aufenthalt.',
    'Regional Day Trips': 'Tagesausflüge in der Region',
    'Open Map Directions': 'Route in Maps öffnen',
    'Photo Gallery': 'Fotogalerie',
    'Filter by villa, outdoor cabana, dining, or surroundings, and tap any photograph to view it full screen.': 'Nach Villa, Cabana, Kulinarik oder Umgebung filtern und jedes Foto im Vollbild ansehen.',
    'All Photos': 'Alle Fotos',
    'Property & Gardens': 'Anlage & Gärten',
    'Cookery Demonstrations': 'Kochvorführungen',
    'Food & Dining': 'Essen & Kulinarik',
    'Safari & Experiences': 'Safari & Erlebnisse',
    'Sigiriya & Surroundings': 'Sigiriya & Umgebung',
    'Previous': 'Zurück',
    'Next': 'Weiter',
    'Close': 'Schließen',

    // Book page
    'Select your dates, choose Villa 01 or Villa 02, and include optional cookery, safari, or meal requests in one step.': 'Wählen Sie Ihre Reisedaten, Villa 01 oder Villa 02 sowie optionale Koch-, Safari- oder Essenswünsche in einem Schritt.',
    '1. Select Dates': '1. Reisedaten wählen',
    'Check-in date': 'Anreisedatum',
    'Check-out date': 'Abreisedatum',
    '2. Select Guests': '2. Gästeanzahl',
    'Adults': 'Erwachsene',
    'Children': 'Kinder',
    'Child ages': 'Alter der Kinder',
    '3. Select a Villa': '3. Villa auswählen',
    '4. Optional Services & Dining Requests': '4. Optionale Services & Mahlzeiten',
    '5. Guest Details': '5. Gästedaten',
    'Full name': 'Vollständiger Name',
    'Email address': 'E-Mail-Adresse',
    'Contact number (with country code)': 'Telefonnummer (mit Ländervorwahl)',
    'Country of residence (optional)': 'Wohnsitzland (optional)',
    'Estimated arrival time (optional)': 'Voraussichtliche Ankunftszeit (optional)',
    'Dietary requirements / allergies': 'Ernährungswünsche / Allergien',
    'Special requests or notes': 'Besondere Wünsche oder Hinweise',
    '6. Review Summary': '6. Buchungsübersicht',
    'Submit Booking Request': 'Buchungsanfrage absenden',

    // Footer
    'Ready for a quiet stay in Sigiriya?': 'Bereit für einen ruhigen Aufenthalt in Sigiriya?',
    'Call +94 76 916 7308': 'Anrufen +94 76 916 7308',
    'The Property': 'Die Unterkunft',
    'Our Two Villas': 'Unsere zwei Villen',
    'Explore & Book': 'Entdecken & Buchen',
    'Dining & Meals': 'Kulinarik & Mahlzeiten',
    'Visit & Contact': 'Adresse & Kontakt',
    'Google Maps Directions': 'Google Maps Anfahrt',
    'Owner Dashboard': 'Eigentümer-Dashboard'
  },

  es: {
    'Home': 'Inicio',
    'Stay': 'Villas',
    'Experiences': 'Experiencias',
    'Cabana': 'Cabaña',
    'Dining': 'Gastronomía',
    'Explore': 'Explorar',
    'Gallery': 'Galería',
    'Book Your Stay': 'Reservar Estancia',
    'Menu': 'Menú',
    'View Villas': 'Ver Villas',
    'Check-in': 'Entrada',
    'Check-out': 'Salida',
    'Villa': 'Villa',
    'Check Availability': 'Ver Disponibilidad',
    'Villa Details': 'Detalles de la Villa',
    'Guide': 'Guía',

    'A Stay Near the Heart of Sigiriya': 'Una Estancia Cerca del Corazón de Sigiriya',
    'Two private villas in Kalapuraya with Sri Lankan cookery and safari arrangements.': 'Dos villas privadas en Kalapuraya con demostraciones de cocina de Sri Lanka y safaris.',
    'Two Private Villas in Kalapuraya': 'Dos Villas Privadas en Kalapuraya',
    'Each villa is reserved separately as its own quiet accommodation, with garden access and personal support from your hosts.': 'Cada villa se reserva por separado como alojamiento privado, con acceso al jardín y atención personal de sus anfitriones.',
    'Air-conditioned and soundproofed private villa with an extra-long double bed, hot-shower bathroom, free WiFi, and a garden-view veranda.': 'Villa privada con aire acondicionado e insonorización, cama doble extragrande, baño con ducha caliente, WiFi gratuito y terraza con vista al jardín.',
    'Our second standalone villa, featuring air conditioning, soundproofing, extra-long double bed, private bathroom, and garden-view veranda.': 'Nuestra segunda villa independiente con aire acondicionado, insonorización, cama doble extragrande, baño privado y terraza con vista al jardín.',
    'Bed & comfort': 'Cama y confort',
    'Extra-long double bed, A/C, soundproofing': 'Cama doble extragrande, A/C, insonorización',
    'Amenities': 'Servicios',
    'Private bathroom, free WiFi, veranda, fridge, kettle': 'Baño privado, WiFi gratis, terraza, nevera, hervidor',
    'A Taste of Sri Lanka': 'Un Sabor de Sri Lanka',
    'Home-prepared meals and traditional Sri Lankan cookery demonstrations hosted right at the property.': 'Comidas caseras y demostraciones tradicionales de cocina de Sri Lanka en la misma propiedad.',
    'Request breakfast, lunch, dinner, or a cookery demonstration when submitting your stay enquiry.': 'Solicite desayuno, almuerzo, cena o demostración culinaria al enviar su solicitud de reserva.',
    'Dining Options': 'Opciones de Comida',
    'All Experiences': 'Todas las Experiencias',
    'Meals prepared by prior arrangement · dietary needs noted at booking': 'Comidas bajo petición previa · indique requisitos dietéticos al reservar',
    'More Than a Stay': 'Más que una Estancia',
    'Every experience is requested alongside your villa booking and confirmed directly by the property team.': 'Cada experiencia se solicita junto con la reserva de su villa y es confirmada directamente por el equipo.',
    'Sri Lankan Cookery Demonstration': 'Demostración de Cocina de Sri Lanka',
    'Hosted at the property. Learn about traditional ingredients, spice preparation, and local cooking methods.': 'En la propiedad. Conozca ingredientes tradicionales, especias y métodos de cocina local.',
    'Safari Arrangements': 'Organización de Safaris',
    'Coordinate jeep transport and regional wildlife safari arrangements to suit your travel dates.': 'Coordinamos transporte en jeep y safaris de fauna local según las fechas de su viaje.',
    'Outdoor Cabana': 'Cabaña Exterior',
    'A shaded garden pavilion where staying guests can read, rest between excursions, and enjoy the quiet surroundings.': 'Un pabellón sombreado en el jardín para leer, descansar entre excursiones y disfrutar de la tranquilidad.',
    'Explore Sigiriya': 'Explorar Sigiriya',
    'Beyond Lion Rock, quiet lakes, temple viewpoints, and ancient stone walls reward an unhurried stay.': 'Más allá de la Roca del León, lagos tranquilos, miradores y antiguas ruinas invitan a quedarse más tiempo.',
    'Sigiriya Rock Fortress': 'Fortaleza de Roca de Sigiriya',
    'Ancient water gardens, frescoes, and the 5th-century summit citadel rising above the surrounding forest.': 'Antiguos jardines acuáticos, frescos y la ciudadela del siglo V sobre el bosque.',
    'Pidurangala Rock': 'Roca Pidurangala',
    'Neighbouring temple climb prized at sunrise and sunset for its direct view facing Sigiriya Rock Fortress.': 'Templo vecino apreciado al amanecer y atardecer por su vista directa frente a Sigiriya.',
    'Mapagala & Kayam Wewa': 'Mapagala y Kayam Wewa',
    'Quiet stone walls, sunset viewpoints, and still village tanks away from the busiest trails.': 'Antiguos muros de piedra, miradores al atardecer y lagos tranquilos lejos de las multitudes.',
    'Words from Our Guests': 'Opiniones de Nuestros Huéspedes',
    'Rated 4.9 out of 5 on Google, based on 30 reviews (snapshot checked December 2026).': 'Valorado con 4,9 sobre 5 en Google según 30 reseñas (diciembre de 2026).',
    'View live Google Maps listing': 'Ver ficha en Google Maps',
    'Plan your stay in Sigiriya': 'Planifique su estancia en Sigiriya',
    'Submit a direct booking request for Villa 01 or Villa 02 and include any meal, cookery, or safari requests in one step.': 'Envíe una solicitud directa para Villa 01 o Villa 02 e incluya comidas, cocina o safari en un solo paso.',
    'Browse Gallery': 'Ver Galería',
    'Direct Contact & Location': 'Contacto Directo y Ubicación',
    'Property': 'Propiedad',
    'Address': 'Dirección',
    'Check-in / out': 'Entrada / Salida',
    'Check-in from 12:00 PM · Check-out 6:00 AM – 11:00 AM': 'Entrada desde las 12:00 · Salida 06:00 – 11:00',
    'Phone': 'Teléfono',
    'Directions': 'Cómo llegar',
    'Open Google Maps listing': 'Abrir en Google Maps',

    'Our Two Villas in Sigiriya': 'Nuestras Dos Villas en Sigiriya',
    'Choose between two individual private villas at Sigiriya’s Heaven Villa, each reserved separately for your stay.': 'Elija entre dos villas privadas independientes en Sigiriya’s Heaven Villa, reservadas por separado.',
    'Experiences at the Villa': 'Experiencias en la Villa',
    'Cookery demonstrations, safari arrangements, and the outdoor cabana — requested with your stay and confirmed by your host.': 'Demostraciones culinarias, safaris y cabaña exterior bajo solicitud directa.',
    'Request Cookery Demonstration': 'Solicitar Demostración Culinaria',
    'Request a Safari': 'Solicitar Safari',
    'Plan Your Stay': 'Planificar Estancia',
    'Outdoor Cabana & Restaurant': 'Cabaña Exterior y Restaurante',
    'A quiet garden pavilion for staying guests, paired with flexible home-cooked meals and local restaurant options in Sigiriya.': 'Un tranquilo pabellón de jardín para huéspedes, junto con comidas caseras y opciones locales.',
    'The Outdoor Cabana': 'La Cabaña Exterior',
    'Dining & Sri Lankan Meals': 'Gastronomía y Comida Local',
    'Flexible meal arrangements prepared by prior request, alongside local restaurant preferences submitted during booking.': 'Comidas preparadas bajo petición previa y preferencias de restaurante al reservar.',
    'Meals at the Property': 'Comidas en la Propiedad',
    'Restaurant Selection': 'Selección de Restaurantes',
    'Dining Preferences in Booking': 'Preferencias al Reservar',
    'Breakfast, Lunch & Dinner': 'Desayuno, Almuerzo y Cena',
    'Allergies & Preferences': 'Alergias y Preferencias',
    'Cookery Demonstration': 'Demostración de Cocina',
    'Neighbouring viewpoints, quiet lakes, and ancient stone sites around Sigiriya Rock Fortress reward an unhurried stay.': 'Miradores cercanos, lagos tranquilos y ruinas históricas alrededor de Sigiriya.',
    'Regional Day Trips': 'Excursiones Regionales',
    'Open Map Directions': 'Ver Ruta en Mapa',
    'Photo Gallery': 'Galería de Fotos',
    'Filter by villa, outdoor cabana, dining, or surroundings, and tap any photograph to view it full screen.': 'Filtre por villa, cabaña, gastronomía o entorno y toque cualquier foto para ampliarla.',
    'All Photos': 'Todas las Fotos',
    'Property & Gardens': 'Propiedad y Jardines',
    'Cookery Demonstrations': 'Demostraciones Culinarias',
    'Food & Dining': 'Comida y Mesa',
    'Safari & Experiences': 'Safari y Experiencias',
    'Sigiriya & Surroundings': 'Sigiriya y Alrededores',
    'Previous': 'Anterior',
    'Next': 'Siguiente',
    'Close': 'Cerrar',

    'Select your dates, choose Villa 01 or Villa 02, and include optional cookery, safari, or meal requests in one step.': 'Elija fechas, seleccione Villa 01 o Villa 02 e incluya solicitudes de cocina, safari o comidas.',
    '1. Select Dates': '1. Seleccionar Fechas',
    'Check-in date': 'Fecha de entrada',
    'Check-out date': 'Fecha de salida',
    '2. Select Guests': '2. Huéspedes',
    'Adults': 'Adultos',
    'Children': 'Niños',
    'Child ages': 'Edades de los niños',
    '3. Select a Villa': '3. Elegir Villa',
    '4. Optional Services & Dining Requests': '4. Servicios y Comidas Opcionales',
    '5. Guest Details': '5. Datos del Huésped',
    'Full name': 'Nombre completo',
    'Email address': 'Correo electrónico',
    'Contact number (with country code)': 'Teléfono de contacto (con prefijo)',
    'Country of residence (optional)': 'País de residencia (opcional)',
    'Estimated arrival time (optional)': 'Hora estimada de llegada (opcional)',
    'Dietary requirements / allergies': 'Requisitos dietéticos / alergias',
    'Special requests or notes': 'Peticiones especiales o notas',
    '6. Review Summary': '6. Resumen de Solicitud',
    'Submit Booking Request': 'Enviar Solicitud de Reserva',

    'Ready for a quiet stay in Sigiriya?': '¿Listo para una estancia tranquila en Sigiriya?',
    'Call +94 76 916 7308': 'Llamar +94 76 916 7308',
    'The Property': 'La Propiedad',
    'Our Two Villas': 'Nuestras Dos Villas',
    'Explore & Book': 'Explorar y Reservar',
    'Dining & Meals': 'Gastronomía',
    'Visit & Contact': 'Ubicación y Contacto',
    'Google Maps Directions': 'Cómo llegar en Google Maps',
    'Owner Dashboard': 'Panel del Propietario'
  },

  ru: {
    'Home': 'Главная',
    'Stay': 'Виллы',
    'Experiences': 'Впечатления',
    'Cabana': 'Кабана',
    'Dining': 'Кухня',
    'Explore': 'Сигирия',
    'Gallery': 'Галерея',
    'Book Your Stay': 'Забронировать',
    'Menu': 'Меню',
    'View Villas': 'Смотреть виллы',
    'Check-in': 'Заезд',
    'Check-out': 'Выезд',
    'Villa': 'Вилла',
    'Check Availability': 'Проверить даты',
    'Villa Details': 'Подробнее о вилле',
    'Guide': 'Гид',

    'A Stay Near the Heart of Sigiriya': 'Отдых в самом сердце Сигирии',
    'Two private villas in Kalapuraya with Sri Lankan cookery and safari arrangements.': 'Две отдельные виллы в Калапурайе с кулинарными мастер-классами и организацией сафари.',
    'Two Private Villas in Kalapuraya': 'Две частные виллы в Калапурайе',
    'Each villa is reserved separately as its own quiet accommodation, with garden access and personal support from your hosts.': 'Каждая вилла бронируется отдельно как уединённое жильё с выходом в сад и вниманием хозяев.',
    'Air-conditioned and soundproofed private villa with an extra-long double bed, hot-shower bathroom, free WiFi, and a garden-view veranda.': 'Частная вилла с кондиционером и звукоизоляцией, удлинённой двуспальной кроватью, горячим душем, бесплатным Wi-Fi и верандой с видом на сад.',
    'Our second standalone villa, featuring air conditioning, soundproofing, extra-long double bed, private bathroom, and garden-view veranda.': 'Вторая отдельная вилла с кондиционером, звукоизоляцией, удлинённой двуспальной кроватью, собственной ванной и верандой в сад.',
    'Bed & comfort': 'Кровать и комфорт',
    'Extra-long double bed, A/C, soundproofing': 'Удлинённая двуспальная кровать, кондиционер, звукоизоляция',
    'Amenities': 'Удобства',
    'Private bathroom, free WiFi, veranda, fridge, kettle': 'Ванная комната, Wi-Fi, веранда, холодильник, чайник',
    'A Taste of Sri Lanka': 'Вкус Шри-Ланки',
    'Home-prepared meals and traditional Sri Lankan cookery demonstrations hosted right at the property.': 'Домашние блюда и традиционные демонстрации ланкийской кухни прямо на территории виллы.',
    'Request breakfast, lunch, dinner, or a cookery demonstration when submitting your stay enquiry.': 'Закажите завтрак, обед, ужин или кулинарный мастер-класс при оформлении заявки.',
    'Dining Options': 'Варианты питания',
    'All Experiences': 'Все впечатления',
    'Meals prepared by prior arrangement · dietary needs noted at booking': 'Питание по предварительному заказу · укажите диетические пожелания',
    'More Than a Stay': 'Больше, чем просто проживание',
    'Every experience is requested alongside your villa booking and confirmed directly by the property team.': 'Любую услугу можно запросить вместе с бронированием виллы — подтверждение напрямую от хозяев.',
    'Sri Lankan Cookery Demonstration': 'Кулинарный мастер-класс Шри-Ланки',
    'Hosted at the property. Learn about traditional ingredients, spice preparation, and local cooking methods.': 'Проводится на вилле. Познакомьтесь с местными специями, ингредиентами и традиционными рецептами.',
    'Safari Arrangements': 'Организация сафари',
    'Coordinate jeep transport and regional wildlife safari arrangements to suit your travel dates.': 'Поможем организовать джип-сафари и трансфер в национальные парки под ваши даты.',
    'Outdoor Cabana': 'Садовая кабана',
    'A shaded garden pavilion where staying guests can read, rest between excursions, and enjoy the quiet surroundings.': 'Уютный тенистый павильон в саду для отдыха, чтения и спокойных вечеров.',
    'Explore Sigiriya': 'Исследуйте Сигирию',
    'Beyond Lion Rock, quiet lakes, temple viewpoints, and ancient stone walls reward an unhurried stay.': 'Помимо Львиной скалы, вокруг вас ждут тихие озёра, смотровые площадки и древние руины.',
    'Sigiriya Rock Fortress': 'Скальная крепость Сигирия',
    'Ancient water gardens, frescoes, and the 5th-century summit citadel rising above the surrounding forest.': 'Древние водные сады, фрески и цитадель V века над кронами джунглей.',
    'Pidurangala Rock': 'Скала Пидурангала',
    'Neighbouring temple climb prized at sunrise and sunset for its direct view facing Sigiriya Rock Fortress.': 'Соседняя скала с храмом, знаменитая панорамным видом на Сигирию на рассвете и закате.',
    'Mapagala & Kayam Wewa': 'Мапагала и озеро Каям Вева',
    'Quiet stone walls, sunset viewpoints, and still village tanks away from the busiest trails.': 'Древние каменные стены, закатные виды и тихие озёра вдали от туристической суеты.',
    'Words from Our Guests': 'Отзывы наших гостей',
    'Rated 4.9 out of 5 on Google, based on 30 reviews (snapshot checked December 2026).': 'Оценка 4,9 из 5 в Google на основе 30 отзывов (данные на декабрь 2026 г.).',
    'View live Google Maps listing': 'Открыть отзывы в Google Maps',
    'Plan your stay in Sigiriya': 'Спланируйте отдых в Сигирии',
    'Submit a direct booking request for Villa 01 or Villa 02 and include any meal, cookery, or safari requests in one step.': 'Отправьте прямую заявку на Villa 01 или Villa 02, добавив пожелания по питанию, кухне или сафари.',
    'Browse Gallery': 'Смотреть галерею',
    'Direct Contact & Location': 'Контакты и расположение',
    'Property': 'Объект',
    'Address': 'Адрес',
    'Check-in / out': 'Заезд / Выезд',
    'Check-in from 12:00 PM · Check-out 6:00 AM – 11:00 AM': 'Заезд с 12:00 · Выезд с 06:00 до 11:00',
    'Phone': 'Телефон',
    'Directions': 'Маршрут',
    'Open Google Maps listing': 'Открыть на Google Картах',

    'Our Two Villas in Sigiriya': 'Две наши виллы в Сигирии',
    'Choose between two individual private villas at Sigiriya’s Heaven Villa, each reserved separately for your stay.': 'Выберите одну из двух отдельных частных вилл в Sigiriya’s Heaven Villa.',
    'Experiences at the Villa': 'Впечатления на вилле',
    'Cookery demonstrations, safari arrangements, and the outdoor cabana — requested with your stay and confirmed by your host.': 'Кулинарные демонстрации, сафари и садовая кабана — по запросу при бронировании.',
    'Request Cookery Demonstration': 'Запросить мастер-класс',
    'Request a Safari': 'Запросить сафари',
    'Plan Your Stay': 'Спланировать отдых',
    'Outdoor Cabana & Restaurant': 'Садовая кабана и ресторан',
    'A quiet garden pavilion for staying guests, paired with flexible home-cooked meals and local restaurant options in Sigiriya.': 'Тихий садовый павильон для гостей, домашние блюда и выбор местных ресторанов.',
    'The Outdoor Cabana': 'Садовая кабана',
    'Dining & Sri Lankan Meals': 'Питание и ланкийская кухня',
    'Flexible meal arrangements prepared by prior request, alongside local restaurant preferences submitted during booking.': 'Блюда по предварительному заказу и выбор ресторана при оформлении заявки.',
    'Meals at the Property': 'Питание на вилле',
    'Restaurant Selection': 'Выбор ресторанов',
    'Dining Preferences in Booking': 'Пожелания по питанию',
    'Breakfast, Lunch & Dinner': 'Завтрак, обед и ужин',
    'Allergies & Preferences': 'Аллергии и предпочтения',
    'Cookery Demonstration': 'Кулинарный мастер-класс',
    'Neighbouring viewpoints, quiet lakes, and ancient stone sites around Sigiriya Rock Fortress reward an unhurried stay.': 'Смотровые площадки, тихие озёра и древние памятники вокруг скалы Сигирия.',
    'Regional Day Trips': 'Экскурсии по региону',
    'Open Map Directions': 'Открыть маршрут на карте',
    'Photo Gallery': 'Фотогалерея',
    'Filter by villa, outdoor cabana, dining, or surroundings, and tap any photograph to view it full screen.': 'Фильтруйте по виллам, кабане, кухне или окрестностям и нажимайте на фото для увеличения.',
    'All Photos': 'Все фото',
    'Property & Gardens': 'Территория и сад',
    'Cookery Demonstrations': 'Кулинария',
    'Food & Dining': 'Блюда и ужины',
    'Safari & Experiences': 'Сафари и впечатления',
    'Sigiriya & Surroundings': 'Сигирия и окрестности',
    'Previous': 'Назад',
    'Next': 'Далее',
    'Close': 'Закрыть',

    'Select your dates, choose Villa 01 or Villa 02, and include optional cookery, safari, or meal requests in one step.': 'Выберите даты, виллу (Villa 01 или Villa 02) и добавьте пожелания по кухне, сафари или питанию.',
    '1. Select Dates': '1. Выбор дат',
    'Check-in date': 'Дата заезда',
    'Check-out date': 'Дата выезда',
    '2. Select Guests': '2. Гости',
    'Adults': 'Взрослые',
    'Children': 'Дети',
    'Child ages': 'Возраст детей',
    '3. Select a Villa': '3. Выбор виллы',
    '4. Optional Services & Dining Requests': '4. Доп. услуги и питание',
    '5. Guest Details': '5. Данные гостя',
    'Full name': 'Полное имя',
    'Email address': 'Электронная почта',
    'Contact number (with country code)': 'Телефон (с кодом страны)',
    'Country of residence (optional)': 'Страна проживания (необязательно)',
    'Estimated arrival time (optional)': 'Время прибытия (необязательно)',
    'Dietary requirements / allergies': 'Диета / аллергии',
    'Special requests or notes': 'Особые пожелания',
    '6. Review Summary': '6. Сводка заявки',
    'Submit Booking Request': 'Отправить заявку',

    'Ready for a quiet stay in Sigiriya?': 'Готовы к спокойному отдыху в Сигирии?',
    'Call +94 76 916 7308': 'Позвонить +94 76 916 7308',
    'The Property': 'О вилле',
    'Our Two Villas': 'Наши две виллы',
    'Explore & Book': 'Гид и бронь',
    'Dining & Meals': 'Питание',
    'Visit & Contact': 'Адрес и контакты',
    'Google Maps Directions': 'Маршрут на Google Картах',
    'Owner Dashboard': 'Панель владельца'
  }
};

// Dynamic record translations (for content fetched from bootstrap.json / SQLite)
export const DYNAMIC_MAP = {
  de: {
    villas: {
      'villa-01': {
        description: 'Klimatisierte und schallisolierte Privatvilla in Kalapuraya (ca. 1,2 km vom Sigiriya-Felsen) mit extra langem Doppelbett, Bad mit Warmwasserdusche und schattiger Veranda.',
        bed_configuration: 'Extra langes Doppelbett',
        bathroom_details: 'Privates Bad mit Warmwasserdusche, Bidet & Pflegeprodukten',
        air_conditioning: 'Klimaanlage & Schallisolierung',
        outdoor_area: 'Private Veranda / Terrasse mit Gartenblick',
        rate_note: 'Tagespreis auf Anfrage bestätigt'
      },
      'villa-02': {
        description: 'Unsere zweite freistehende Privatvilla mit Klimaanlage, Schallisolierung, extra langem Doppelbett, kostenlosem WLAN und ruhiger Gartenveranda.',
        bed_configuration: 'Extra langes Doppelbett',
        bathroom_details: 'Privates Bad mit Warmwasserdusche, Bidet & Pflegeprodukten',
        air_conditioning: 'Klimaanlage & Schallisolierung',
        outdoor_area: 'Private Veranda / Terrasse mit Gartenblick',
        rate_note: 'Tagespreis auf Anfrage bestätigt'
      }
    },
    attractions: {
      'sigiriya-rock-fortress': {
        name: 'Felsenfestung Sigiriya',
        category: 'Weltkulturerbe',
        summary: 'Die Zitadelle aus dem 5. Jahrhundert hoch über dem umliegenden Wald, berühmt für Wassergärten, Fresken, Löwentatzen-Terrasse und Panoramablick.',
        visitor_notes: 'Starten Sie früh am Morgen, um der Mittagshitze zu entgehen und genügend Zeit für Gärten und Aufstieg zu haben.',
        distance_note: 'Ca. 1,2 km von der Unterkunft entfernt'
      },
      'pidurangala-rock': {
        name: 'Pidurangala-Felsen',
        category: 'Aussichtspunkt & Tempel',
        summary: 'Die benachbarte Felsformation nördlich von Sigiriya, beliebt bei Sonnenauf- und -untergang für den direkten Blick auf die Felsenfestung.',
        visitor_notes: 'Der Weg führt durch einen aktiven buddhistischen Tempel; angemessene Kleidung und festes Schuhwerk für die Felsen sind erforderlich.',
        distance_note: 'Fußweg & genaue Entfernung auf Anfrage beim Gastgeber'
      },
      'mapagala-fortress': {
        name: 'Mapagala-Festung',
        category: 'Archäologie & Sonnenuntergang',
        summary: 'Antike zyklopische Steinmauern in einem ruhigeren Teil der Landschaft von Sigiriya – geschätzt als entspannter Aussichtspunkt zum Sonnenuntergang.',
        visitor_notes: 'Bitte erkundigen Sie sich vor dem Aufbruch beim Team nach dem aktuellen Zugangsweg.',
        distance_note: 'Lokaler Zugangsweg wird bei Ankunft erklärt'
      },
      'kayam-wewa-lakes': {
        name: 'Kayam Wewa & umliegende Seen',
        category: 'Seen & Dorflandschaft',
        summary: 'Ruhige Stauseen und Wasserflächen rund um Sigiriya, an denen Dorfleben, Vogelwelt und Wasserspiegelungen zum Fotografieren einladen.',
        visitor_notes: 'Beobachten Sie Wildtiere stets aus sicherem, respektvollem Abstand.',
        distance_note: 'Wegbeschreibung durch die Gastgeber'
      }
    }
  },
  es: {
    villas: {
      'villa-01': {
        description: 'Villa privada con aire acondicionado e insonorización en Kalapuraya (aprox. 1,2 km de Sigiriya), cama doble extragrande, baño con ducha caliente y terraza con jardín.',
        bed_configuration: 'Cama doble extragrande',
        bathroom_details: 'Baño privado con ducha caliente, bidé y artículos de aseo',
        air_conditioning: 'Aire acondicionado e insonorización',
        outdoor_area: 'Terraza / porche privado con vista al jardín',
        rate_note: 'Tarifa confirmada bajo consulta'
      },
      'villa-02': {
        description: 'Nuestra segunda villa independiente con aire acondicionado, insonorización, cama doble extragrande, WiFi gratis y tranquila terraza al jardín.',
        bed_configuration: 'Cama doble extragrande',
        bathroom_details: 'Baño privado con ducha caliente, bidé y artículos de aseo',
        air_conditioning: 'Aire acondicionado e insonorización',
        outdoor_area: 'Terraza / porche privado con vista al jardín',
        rate_note: 'Tarifa confirmada bajo consulta'
      }
    },
    attractions: {
      'sigiriya-rock-fortress': {
        name: 'Fortaleza de Roca de Sigiriya',
        category: 'Patrimonio Histórico',
        summary: 'Ciudadela y palacio del siglo V sobre el bosque, famosa por sus jardines acuáticos, frescos, terraza de los leones y cima panorámica.',
        visitor_notes: 'Comience temprano por la mañana para evitar el calor del mediodía y recorrer con calma los jardines y la subida.',
        distance_note: 'Aprox. 1,2 km de la propiedad'
      },
      'pidurangala-rock': {
        name: 'Roca Pidurangala',
        category: 'Mirador y Templo',
        summary: 'Formación rocosa vecina al norte de Sigiriya, visitada al amanecer y atardecer por su vista directa frente a la Roca del León.',
        visitor_notes: 'Pasa por un templo budista activo; se requiere vestimenta respetuosa y calzado firme para el tramo final de rocas.',
        distance_note: 'Ruta a pie y distancia confirmadas con el anfitrión'
      },
      'mapagala-fortress': {
        name: 'Fortaleza de Mapagala',
        category: 'Sitio Arqueológico y Atardecer',
        summary: 'Antiguos muros ciclópeos de piedra en una zona más tranquila de Sigiriya, valorados como mirador sereno al atardecer.',
        visitor_notes: 'Confirme el acceso y las condiciones con el equipo de la villa antes de salir.',
        distance_note: 'Indicaciones locales al llegar'
      },
      'kayam-wewa-lakes': {
        name: 'Kayam Wewa y Lagos Cercanos',
        category: 'Lagos y Paisaje Rural',
        summary: 'Embalses tranquilos alrededor de Sigiriya donde la vida rural, las aves y los reflejos del bosque crean un entorno ideal para fotografía.',
        visitor_notes: 'Observe la fauna silvestre desde una distancia segura y respetuosa.',
        distance_note: 'Indicaciones proporcionadas por la villa'
      }
    }
  },
  ru: {
    villas: {
      'villa-01': {
        description: 'Частная вилла с кондиционером и звукоизоляцией в Калапурайе (~1,2 км от скалы Сигирия): удлинённая двуспальная кровать, горячий душ и тенистая веранда.',
        bed_configuration: 'Удлинённая двуспальная кровать',
        bathroom_details: 'Собственная ванная с горячим душем, биде и туалетно-косметическими принадлежностями',
        air_conditioning: 'Кондиционер и звукоизоляция',
        outdoor_area: 'Частная веранда с видом на сад',
        rate_note: 'Стоимость подтверждается по запросу'
      },
      'villa-02': {
        description: 'Вторая отдельная вилла с кондиционером, звукоизоляцией, удлинённой двуспальной кроватью, бесплатным Wi-Fi и тихой верандой с видом на сад.',
        bed_configuration: 'Удлинённая двуспальная кровать',
        bathroom_details: 'Собственная ванная с горячим душем, биде и туалетно-косметическими принадлежностями',
        air_conditioning: 'Кондиционер и звукоизоляция',
        outdoor_area: 'Частная веранда с видом на сад',
        rate_note: 'Стоимость подтверждается по запросу'
      }
    },
    attractions: {
      'sigiriya-rock-fortress': {
        name: 'Скальная крепость Сигирия',
        category: 'Объект наследия',
        summary: 'Цитадель V века над зелёным лесом, известная своими водными садами, фресками, террасой Львиных лап и панорамной вершиной.',
        visitor_notes: 'Выходите пораньше утром, чтобы избежать полуденной жары и спокойно осмотреть сады и подъём.',
        distance_note: 'Около 1,2 км от виллы'
      },
      'pidurangala-rock': {
        name: 'Скала Пидурангала',
        category: 'Смотровая площадка и храм',
        summary: 'Соседняя скала к северу от Сигирии, популярная на рассвете и закате благодаря прямому виду на Львиную скалу.',
        visitor_notes: 'Путь проходит через действующий буддийский храм; необходима скромная одежда и удобная обувь для финального подъёма.',
        distance_note: 'Пеший маршрут уточняйте у хозяев'
      },
      'mapagala-fortress': {
        name: 'Крепость Мапагала',
        category: 'Археология и закат',
        summary: 'Древние циклопические каменные стены в более тихом уголке Сигирии — отличное место для спокойного заката.',
        visitor_notes: 'Перед выходом уточните маршрут у команды виллы.',
        distance_note: 'Подскажем дорогу по прибытии'
      },
      'kayam-wewa-lakes': {
        name: 'Озеро Каям Вева и водоёмы',
        category: 'Озёра и природа',
        summary: 'Тихие озёра вокруг Сигирии с отражением скал, птицами и спокойной деревенской атмосферой.',
        visitor_notes: 'Наблюдайте за дикой природой с безопасного и уважительного расстояния.',
        distance_note: 'Точные ориентиры дадут на вилле'
      }
    }
  }
};

export function getLang() {
  const urlLang = new URLSearchParams(window.location.search).get('lang');
  if (urlLang && SUPPORTED_LANGS.includes(urlLang)) {
    localStorage.setItem('shv_lang', urlLang);
    return urlLang;
  }
  const saved = localStorage.getItem('shv_lang');
  return saved && SUPPORTED_LANGS.includes(saved) ? saved : 'en';
}

export function setLang(lang) {
  if (!SUPPORTED_LANGS.includes(lang)) return;
  localStorage.setItem('shv_lang', lang);
  document.documentElement.lang = lang;
  applyTranslations(lang);
  updateSwitcherUI(lang);
  window.dispatchEvent(new CustomEvent('shv:langchange', { detail: { lang } }));
}

export function t(text, lang = getLang()) {
  if (lang === 'en' || !text) return text;
  const dict = TEXT_MAP[lang];
  if (!dict) return text;
  const trimmed = text.trim();
  return dict[trimmed] || text;
}

export function translateDynamicRecord(kind, slugOrKey, record, lang = getLang()) {
  if (lang === 'en' || !record) return record;
  const group = DYNAMIC_MAP[lang]?.[kind];
  if (!group || !group[slugOrKey]) return record;
  return { ...record, ...group[slugOrKey] };
}

function applyTranslations(lang) {
  const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
  const nodes = [];
  let n;
  while ((n = walker.nextNode())) {
    if (!n.parentElement) continue;
    const tag = n.parentElement.tagName;
    if (tag === 'SCRIPT' || tag === 'STYLE' || n.parentElement.closest('[data-lang-switcher]')) continue;
    if (!n._origEn) {
      const trimmed = n.nodeValue.trim();
      if (!trimmed) continue;
      n._origEn = n.nodeValue;
    }
    nodes.push(n);
  }

  for (const node of nodes) {
    const orig = node._origEn;
    const lead = orig.match(/^\s*/)[0];
    const trail = orig.match(/\s*$/)[0];
    const core = orig.trim();
    const translated = lang === 'en' ? core : (TEXT_MAP[lang]?.[core] || core);
    node.nodeValue = `${lead}${translated}${trail}`;
  }
}

function updateSwitcherUI(active) {
  document.querySelectorAll('[data-lang-btn]').forEach((btn) => {
    btn.setAttribute('aria-pressed', String(btn.dataset.langBtn === active));
  });
}

export function mountLanguageSwitcher() {
  const navActions = document.querySelector('.nav-actions');
  if (!navActions || navActions.querySelector('[data-lang-switcher]')) return;

  const wrap = document.createElement('div');
  wrap.className = 'lang-switcher';
  wrap.setAttribute('data-lang-switcher', '');
  wrap.setAttribute('role', 'group');
  wrap.setAttribute('aria-label', 'Language');

  const labels = { en: 'English', de: 'Deutsch', es: 'Español', ru: 'Русский' };
  const current = getLang();

  wrap.innerHTML = SUPPORTED_LANGS.map((code) => `
    <button
      type="button"
      class="lang-btn"
      data-lang-btn="${code}"
      aria-pressed="${code === current}"
      title="${labels[code]}"
      aria-label="${labels[code]}"
    >${FLAGS[code]}</button>
  `).join('');

  wrap.querySelectorAll('[data-lang-btn]').forEach((btn) => {
    btn.addEventListener('click', () => setLang(btn.dataset.langBtn));
  });

  navActions.prepend(wrap);

  if (current !== 'en') {
    document.documentElement.lang = current;
    applyTranslations(current);
  }
}
