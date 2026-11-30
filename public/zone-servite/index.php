<?php
$L = json_decode(<<<'JSON'
{
 "slug": "zone-servite",
 "title": "Imbianchino in provincia di Ferrara – Cento, Comacchio, Argenta e altri comuni | VerniciaNegozi.it",
 "desc": "Imbianchino a Ferrara e provincia: Cento, Comacchio, Argenta, Bondeno, Copparo, Codigoro, Portomaggiore, Vigarano e comuni vicini. Preventivo gratuito.",
 "h1": "Zone servite in provincia di Ferrara",
 "intro": "Lavoriamo a Ferrara città e in tutta la provincia. Per i comuni più lontani concordiamo il sopralluogo in giornata.",
 "sections": [
  [
   "Comuni dove lavoriamo",
   "<ul><li>Ferrara e frazioni</li><li>Cento</li><li>Comacchio e Lidi</li><li>Argenta</li><li>Bondeno</li><li>Copparo</li><li>Codigoro</li><li>Portomaggiore</li><li>Vigarano Mainarda</li><li>Poggio Renatico</li><li>Terre del Reno</li><li>Riva del Po e comuni vicini</li></ul>"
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
