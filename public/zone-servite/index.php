<?php
$L = json_decode(<<<'JSON'
{
 "slug": "zone-servite",
 "title": "Imbianchino in provincia di Ferrara – Cento, Comacchio, Argenta e altri comuni | VerniciaNegozi.it",
 "desc": "Imbianchino a Ferrara e provincia: Cento, Comacchio, Porto Garibaldi, Argenta, Bondeno, Copparo, Codigoro, Portomaggiore, Fiscaglia, Migliarino e comuni vicini. Preventivo gratuito.",
 "h1": "Zone servite in provincia di Ferrara",
 "intro": "Lavoriamo a Ferrara città e in tutta la provincia. Per i comuni più lontani concordiamo il sopralluogo in giornata.",
 "sections": [
  [
   "Comuni dove lavoriamo",
   "<ul><li><a href=\"/imbianchino-ferrara/\">Ferrara e frazioni</a></li><li><a href=\"/imbianchino-codigoro/\">Codigoro</a></li><li><a href=\"/imbianchino-portomaggiore/\">Portomaggiore</a></li><li><a href=\"/imbianchino-fiscaglia/\">Fiscaglia</a></li><li><a href=\"/imbianchino-comacchio-porto-garibaldi/\">Comacchio e Porto Garibaldi</a></li><li><a href=\"/imbianchino-argenta/\">Argenta</a></li><li><a href=\"/imbianchino-copparo/\">Copparo</a></li><li><a href=\"/imbianchino-cento/\">Cento</a></li><li><a href=\"/imbianchino-bondeno/\">Bondeno</a></li><li>Vigarano Mainarda, Poggio Renatico, Terre del Reno, Riva del Po, Tresignana, Goro, Mesola, Lagosanto, Ostellato, Masi Torello, Voghiera e comuni vicini</li></ul>"
  ],
  [
   "Lidi e attività stagionali",
   "<p>Per bar, stabilimenti e negozi dei Lidi di Comacchio organizziamo i lavori prima dell'apertura della stagione, così riapri con il locale rinnovato.</p>"
  ]
 ],
 "faq": [
  [
   "Il sopralluogo fuori Ferrara è a pagamento?",
   "No, il sopralluogo e il preventivo sono gratuiti in tutta la provincia."
  ],
  [
   "Lavorate anche fuori provincia?",
   "Per lavori grandi valutiamo anche zone vicine: contattaci e ne parliamo."
  ]
 ]
}
JSON, true);
require __DIR__.'/../../includes/landing.php';
