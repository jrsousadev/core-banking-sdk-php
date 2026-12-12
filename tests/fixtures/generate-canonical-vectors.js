// Gera tests/fixtures/canonical-vectors.json com o algoritmo REAL do servidor
// (signature.service.ts): JSON.parse -> remove "signature" do topo ->
// sortObjectKeys recursivo (atribuição em objeto novo) -> JSON.stringify ->
// HMAC-SHA256 em hex.
//
// Uso (só para quem mantém o SDK; não é dependência do pacote):
//   node tests/fixtures/generate-canonical-vectors.js > tests/fixtures/canonical-vectors.json
"use strict";

const crypto = require("crypto");

function sortObjectKeys(obj) {
  if (obj === null || typeof obj !== "object" || obj instanceof Date) return obj;
  if (Array.isArray(obj)) return obj.map(sortObjectKeys);
  const sorted = {};
  Object.keys(obj)
    .sort()
    .forEach((key) => {
      sorted[key] = sortObjectKeys(obj[key]);
    });
  return sorted;
}

function canonical(rawBody) {
  const { signature, ...rest } = JSON.parse(rawBody);
  return JSON.stringify(sortObjectKeys(rest));
}

const secret = "whsec_canonical_vectors_01";

const cases = [
  {
    name: "objetos e arrays vazios continuam distintos",
    rawBody: '{"b":1,"a":{},"c":[],"d":[{},[]],"e":{"y":[],"x":{}}}',
  },
  {
    name: "chaves numéricas seguem a ordem de propriedades do JS",
    rawBody:
      '{"b":1,"10":2,"9":3,"a":4,"01":5,"4294967294":6,"4294967295":7,"-1":8,"0":9}',
  },
  {
    name: "números escritos como o JS escreve",
    rawBody:
      '{"a":1.0,"b":1e21,"c":1e-7,"d":0.000001,"e":-0,"f":-0.0,"g":1.5e300,"h":123456789012345678901,"i":5e-324,"j":9007199254740993,"k":0.1,"l":-2.5,"m":100,"n":1E2,"o":12345678901234567890,"p":1e400,"q":0.30000000000000004,"r":-1.5e-10,"s":123.456,"t":1e20,"u":2.5e-7}',
  },
  {
    name: "escapes de string, unicode e ordem UTF-16 das chaves",
    rawBody:
      '{"s":"a\\u2028b\\u2029c\\td\\u0001e\\u007ff\\"g\\\\h/i\\ud83d\\ude00\\u00e9\\b\\f\\n\\r\\u001f","\\u00e9":1,"e":2,"z\\ud83d\\ude00":1,"z\\uffff":2,"Z":3,"_":4,"":5}',
  },
  {
    name: "__proto__ é descartado pela atribuição do sortObjectKeys",
    rawBody: '{"a":1,"__proto__":{"x":1},"n":{"__proto__":2,"k":3}}',
  },
  {
    name: "signature só sai do topo",
    rawBody:
      '{"signature":"abc","event":"cashin.paid","data":{"signature":"fica","amount":100}}',
  },
];

const out = {
  description:
    "Vetores de canonicalização gerados com node a partir do algoritmo de signature.service.ts. NÃO edite à mão: rode generate-canonical-vectors.js.",
  secret,
  cases: cases.map((c) => {
    const canon = canonical(c.rawBody);
    return {
      name: c.name,
      rawBody: c.rawBody,
      canonical: canon,
      signature: crypto.createHmac("sha256", secret).update(canon).digest("hex"),
    };
  }),
};

// Escapa tudo que não é ASCII imprimível para o arquivo ficar legível e
// estável em qualquer editor (o json_decode do PHP reconstrói os caracteres).
process.stdout.write(
  JSON.stringify(out, null, 2).replace(
    /[\u007f-￿]/g,
    (c) => "\\u" + c.charCodeAt(0).toString(16).padStart(4, "0"),
  ) + "\n",
);
