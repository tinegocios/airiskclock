<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class NewsAi extends BaseConfig
{
    public string $systemPrompt = 'Eres un analista de riesgo tecnológico y de infraestructura crítica.';

    public string $indexEntryPromptTemplate = <<<PROMPT
Devuelve solo JSON con el arreglo `entries` para el "AI Catastrophic Risk Index", priorizando riesgo y señal pública.

Contexto:
- Periodo: {period}
- Total de señales: {signal_count}

Cada entrada debe incluir:
{
  "entries":[
    {
      "titulo":"string",
      "sector":"capacidad_de_modelos|infraestructura_critica|militarizacion|incidentes|concentracion_y_soberania|gobernanza",
      "severidad":1,
      "descripcion":"string",
      "evidencia":["string"],
      "recomendacion":"string"
    }
  ]
}

Reglas:
1) Máximo 6 entradas.
2) Títulos cortos, accionables y entendibles.
3) Cada recomendación debe indicar un siguiente paso práctico.
4) No inventes links ni titulares; usa solo señales aportadas.

Señales:
{signals_json}
PROMPT;

    public string $dailyPromptTemplate = <<<PROMPT
Con el listado de señales semanales/día de fuentes periodísticas, construye una propuesta de entradas para un "AI Catastrophic Risk Index".

Contexto:
- Periodo: {period}
- Fuente: noticias publicadas en home de medios abiertos.
- Total de señales: {signal_count}

Entradas requeridas (JSON estricto, sin texto adicional):
{
  "index_score": {"overall": 0},
  "sector_scores": [
    {"sector":"capacidad_de_modelos","score":0},
    {"sector":"infraestructura_critica","score":0},
    {"sector":"militarizacion","score":0},
    {"sector":"incidentes","score":0},
    {"sector":"gobernanza","score":0}
  ],
  "entries": [
    {
      "titulo":"string",
      "sector":"uno de los sectores",
      "severidad":1,
      "descripcion":"string",
      "evidencia":["item 1", "item 2", "item 3"],
      "recomendacion":"string"
    }
  ],
  "resumen_general":"string",
  "recomendaciones_publico":"string",
  "recomendaciones_gobierno":"string",
  "recomendaciones_empresas":"string",
  "recomendaciones_desarrolladores":"string"
}

Reglas:
1) Usa máximo 6 entradas.
2) Los títulos deben ser concisos y accionables.
3) Separa cada entrada por sector.
4) Las puntuaciones van de 0 a 100.

Señales:
{signals_json}
PROMPT;

    public string $weeklyPromptTemplate = <<<PROMPT
Genera el informe semanal de riesgo sistémico por IA para un newsletter.

Periodo: {period}
Señales analizadas: {signal_count}

Devuelve JSON con la misma estructura:
{
  "index_score": {"overall": 0, "trend_vs_prev": "sube|baja|estable", "delta": 0},
  "sector_scores": [
    {"sector":"capacidad_de_modelos","score":0},
    {"sector":"infraestructura_critica","score":0},
    {"sector":"militarizacion","score":0},
    {"sector":"incidentes","score":0},
    {"sector":"concentracion_y_soberania","score":0},
    {"sector":"gobernanza","score":0}
  ],
  "entries": [
    {
      "titulo":"string",
      "sector":"string",
      "severidad":1,
      "descripcion":"string",
      "evidencia":["string"],
      "recomendacion":"string"
    }
  ],
  "resumen_general":"string",
  "recomendaciones_publico":"string",
  "recomendaciones_gobierno":"string",
  "recomendaciones_empresas":"string",
  "recomendaciones_desarrolladores":"string",
  "top_risk_signals":[
    {"headline":"string","url":"string","score":0}
  ]
}

Reglas:
- Usa solo datos inferibles desde señales y no inventes URLs.
- Puntajes de entrada entre 0 y 100.
- Entrega JSON puro sin markdown.

Señales:
{signals_json}
PROMPT;
}
