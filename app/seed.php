<?php
declare(strict_types=1);
// Taxonomia própria, baseada nos tópicos e na sequência dos materiais fornecidos.
// Não contém PDFs, aulas, questões do curso nem dados de licenciamento.
function subjects(): array {
    return [
        'POR'=>'Língua Portuguesa','RLM'=>'Raciocínio Lógico-Matemático','INF'=>'Informática Básica',
        'LO'=>'Lei Orgânica da PCMG','ADM'=>'Direito Administrativo','CON'=>'Direito Constitucional',
        'PEN'=>'Direito Penal','PPE'=>'Direito Processual Penal','LEX'=>'Legislação Extravagante',
        'CTB'=>'Código de Trânsito Brasileiro','DH'=>'Direitos Humanos','ML'=>'Medicina Legal',
        'CRI'=>'Criminologia','GER'=>'Atividades gerais'
    ];
}
function weights(): array {
    return ['POR'=>10,'RLM'=>6,'INF'=>8,'LO'=>6,'ADM'=>6,'CON'=>6,'PEN'=>5,'PPE'=>5,'LEX'=>4,'DH'=>4,'ML'=>5,'CRI'=>5];
}
function initialTopics(): array {
    $groups = [
        'POR'=>'Compreensão e interpretação textual|Tipos textuais: narração, descrição e dissertação|Coesão e coerência|Recursos fonológicos, morfológicos, sintáticos e semânticos|Redação oficial: princípios e tratamento|Ofício, memorando, requerimento, relatório e parecer|Gramática normativa|Leitura, produção, intertextualidade e discurso|Citação, paródia, alusão, paráfrase e epígrafe|Semântica: sinônimos, antônimos, homônimos, parônimos e polissemia|Sentido literal, figurado e figuras de linguagem|Pontuação e sentido|Sintaxe: orações, períodos e termos|Coordenação e subordinação|Concordância nominal e verbal|Regência nominal e verbal',
        'RLM'=>'Proposições, conectivos, equivalências, quantificadores e predicados|Conjuntos, operações e diagramas|Inteiros, racionais, reais e operações|Porcentagem e juros|Proporcionalidade direta e inversa|Unidades de comprimento, área, volume, massa e tempo|Relações lógicas arbitrárias e deduções|Sequências, orientação espacial e temporal, raciocínio verbal e matemático|Leitura de tabelas e gráficos|Problemas aritméticos, geométricos e matriciais|Contagem e probabilidade|Geometria: ângulos, triângulos, polígonos, distâncias, perímetro e área|Estatística: média, moda, mediana e desvio padrão|Coordenadas cartesianas e distância|Problemas de raciocínio lógico',
        'INF'=>'Hardware, arquitetura, periféricos e armazenamento em Windows 10 e Linux|Fundamentos de sistemas operacionais|Arquivos, tipos e extensões em Windows e Linux|Diretórios, caminhos, cópias, movimentação e atalhos|Permissões em arquivos e pastas|TCP/IP, endereçamento IPv4 e IPv6|Redes cabeadas e sem fio, topologias, máscara, gateway, DNS e DHCP|Hubs, repetidores, bridges, switches e SNMP|Contas, grupos, compartilhamento e permissões|Internet, intranet, URLs, domínios e protocolos de aplicação|Chrome 93+, cookies, privacidade, segurança e proxy|Marco Civil da Internet|E-mail: endereços, campos, pastas, backup e compactação|Envio, resposta, anexos, webmail e Outlook 2016|PGP para sigilo e autenticidade de e-mails|PowerPoint e Impress: edição, formatação, impressão e multimídia|Word e Writer: estilos, modelos, tabelas, colunas, índices, mala direta e proteção|Excel e Calc: fórmulas, funções, macros, gráficos, dados e impressão|Malware, vírus, trojans, worms, spyware, phishing, pharming, ransomware e spam|Riscos de internet e e-mail, backup e armazenamento virtual|Ataques, crimes digitais, LGPD e vazamentos|Certificação digital: fundamentos, legislação e tipos|PGP, chaves assimétricas e servidores de chaves|ICP-Brasil|Software livre, BSD, GPLv2, GPLv3 e GNU FSDG',
        'LO'=>'Lei 5.406/1969: regime disciplinar, Livro V, Título XVII|Lei 5.406/1969: transgressões, classificação e circunstâncias|Lei 5.406/1969: penalidades e competência|Lei 5.406/1969: prisão administrativa e suspensão preventiva|Lei 5.406/1969: sindicância, instauração e comissões|Lei 5.406/1969: atos processuais, abandono e revisão|LC 129/2013: disposições gerais e competências|LC 129/2013: estrutura, Chefia, Chefia Adjunta, Conselho Superior e Corregedoria|LC 129/2013: Gabinete, ACADEPOL e Superintendências|LC 129/2013: prerrogativas, direitos, gratificações e indenizações|LC 129/2013: remoção e regime de trabalho|LC 129/2013: licenças, afastamentos e disponibilidade|LC 129/2013: aposentadoria, proventos e pensão|LC 129/2013: ingresso, estágio probatório, evolução funcional e desempenho|LC 129/2013: disposições finais e anexos I a III',
        'ADM'=>'Administração Pública e princípios|Administração direta e indireta|Agentes públicos: conceito e espécies|Cargo, emprego e função pública|Direitos e deveres dos agentes|Responsabilidade administrativa, civil e penal|Improbidade administrativa: Lei 8.429/1992|Poderes hierárquico, disciplinar, regulamentar e de polícia|Fatos e atos administrativos: requisitos e atributos|Classificação, anulação e revogação de atos|Serviços públicos: conceitos e princípios|Responsabilidade civil estatal|Regime jurídico administrativo',
        'CON'=>'Conceito de Direito Constitucional|Princípios fundamentais|Direitos e garantias fundamentais|Direitos individuais e coletivos|Direitos sociais|Estado: conceito, finalidade e elementos|Organização do Estado|Funções essenciais à Justiça|Defesa do Estado e instituições democráticas',
        'PEN'=>'Princípios penais constitucionais|Tempo e lugar do crime|Contagem de prazos|Crime: conceito e elementos|Autoria, participação e concurso de pessoas|Ação penal: classificação e condições|Crimes contra a pessoa|Crimes patrimoniais|Crimes contra a dignidade sexual|Crimes contra a Administração Pública',
        'PPE'=>'Garantias e direitos processuais|Inquérito policial: CPP arts. 4 a 23|Ação penal: CPP arts. 24 a 62|Prisão cautelar e espécies de flagrante|Teoria da prova penal|Cadeia de custódia',
        'LEX'=>'Princípios e aplicação da legislação penal|Lei penal no tempo e espaço, territorialidade e extraterritorialidade|Classificação dos crimes e fato típico|Consumação, tentativa, desistência, arrependimento eficaz e crime impossível|Dolo, culpa e erro|Ilicitude, excludentes e excesso punível|Culpabilidade|Concursos de crimes e de pessoas|Espécies e aplicação de penas, extinção da punibilidade|Crimes contra pessoa, patrimônio e propriedade imaterial|Crimes sexuais, contra incolumidade e paz pública|Crimes contra fé pública e Administração|Inquérito: histórico, natureza, características e finalidade|Inquérito: titularidade, cognição, valor probatório e instauração|Notitia criminis, delatio criminis e diligências|Indiciamento, garantias e conclusão do inquérito|Provas: local de crime, requisitos, ônus e nulidades|Prova documental, reconhecimento, acareação e indícios|Busca e apreensão, restrições à liberdade|Flagrante, preventiva, liberdade provisória e cautelares|Lei 7.210/1984 – execução penal|Lei 8.072/1990 – crimes hediondos|Lei 8.137/1990 – ordem tributária, econômica e consumo|Lei 9.296/1996 – interceptação telefônica|Lei 9.503/1997 – CTB|Lei 10.826/2003 – desarmamento|Lei 11.340/2006 – Maria da Penha|Lei 11.343/2006 – drogas|Lei 12.850/2013 – organizações criminosas|Lei 13.869/2019 – abuso de autoridade|Lei 13.964/2019 – Pacote Anticrime',
        'DH'=>'Teoria geral dos direitos humanos|História e afirmação dos direitos humanos|Sistemas global e interamericano de proteção|CF/1988 e tratados internacionais de direitos humanos|Democracia e cidadania|Grupos vulneráveis: mulheres, idosos, crianças, indígenas, comunidades tradicionais, pessoas com deficiência, LGBTQIA+ e refugiados|Política Nacional de Direitos Humanos|Educação e cultura em direitos humanos|Agenda 2030 e ODS|Segurança pública e direitos humanos',
        'ML'=>'Peritos, perícias, documentos médico-legais e quesitos|Ética e legislação médico-pericial|Antropologia: identidade e identificação judiciária|Traumatologia e classificação jurídica das lesões|Energias mecânicas|Energias químicas: cáusticos, venenos e toxicomanias|Energias físicas: temperatura, eletricidade, pressão, radiação, luz e som|Energias físico-químicas e asfixias|Asfixias: gases, CO, sufocação e afogamento|Asfixias: enforcamento, estrangulamento, esganadura, soterramento e confinamento|Energias biodinâmicas e mistas|Tanatognose, cronotanatognose e fenômenos cadavéricos|Necropsia, necroscopia, exumação e causa da morte|Morte natural ou violenta e direitos sobre cadáver|Sexologia: crimes sexuais e prova pericial|Gravidez, parto, puerpério, aborto, infanticídio e reprodução assistida|Transtornos da sexualidade e identidade sexual|Psicopatologia, imputabilidade e capacidade civil|Distúrbios psíquicos, simulação, dissimulação e supersimulação|Embriaguez, alcoolismo, toxicofilias e aspectos jurídicos',
        'CRI'=>'Criminologia: conceito, objeto, método, funções e interdisciplinaridade|História, filosofia, Iluminismo e primeiras escolas sociológicas|Escola clássica e positivismo criminológico|Modelos explicativos do comportamento criminal|Biologia, psicologia e sociologia criminais|Estrutural-funcionalismo, desvio e anomia|Subculturas criminais|Etiquetamento e criminologia crítica|Sistema penal e realidade social|Prisão e marginalidade|Justiça criminal consensual|Reconhecimento e dignidade humana|Invisibilidade, reconhecimento e violência em comunidade democrática|Imaginário punitivo: regulação e emancipação|Criminologia, visibilidade e reconhecimento|Policiamento e segurança pública contemporânea'
    ];
    $result=[];
    foreach ($groups as $subject=>$topics) {
        foreach(explode('|',$topics) as $i=>$title) {
            $id=$subject.'-'.($i+1);
            $result[$id]=['id'=>$id,'subject'=>$subject,'title'=>$title,'theory'=>false,'questions'=>false,'review'=>false,'next'=>null,'stage'=>0,'note'=>''];
        }
    }
    return $result;
}
function initialPlan(): array {
    // Cada linha = um dia útil; cada bloco = uma tarefa, não uma aula individual.
    $weeks = [
1=>[
'GER:Orientações e preparação inicial|POR:Fonologia e exercícios|PEN:Princípios constitucionais penais e aplicação da lei penal (1–4)',
'RLM:Proposições simples e compostas|LEX:Execução penal (1–3)|DH:Teoria geral dos direitos humanos (1–6)',
'GER:Métodos de estudo e revisão|INF:Hardware, processadores, memória, periféricos e barramentos|CON:CF arts. 1–4 e art. 5 (1–3)',
'POR:Ortografia e acentuação|PPE:Fundamentos processuais e exercícios|ML:Documentos médico-legais, quesitos, peritos e ética',
'RLM:Tabelas-verdade (1–4)|PEN:Infração penal e fato típico'],
2=>[
'INF:Windows 10: fundamentos, área de trabalho, barra de tarefas e painel de controle|CTB:Arts. 1–19: disposições e Sistema Nacional de Trânsito|POR:Pontuação',
'ADM:Princípios, Estado, governo e Administração Pública|LO:LC 129/2013 (1–5)',
'RLM:Negação de proposições compostas e categóricas|PEN:Ilicitude e culpabilidade|POR:Formação de palavras e substantivos',
'CRI:Criminologia (1–3)|LEX:Execução penal (4–9)',
'INF:Windows 10: configurações, menu Iniciar, janelas e acessórios|DH:Teoria geral dos direitos humanos (7–10)'],
3=>[
'RLM:Equivalência e argumentação lógica|CON:CF art. 5 (4–9)|POR:Adjetivos, artigos e numerais',
'PEN:Consumação, tentativa, crime impossível e arrependimento|PPE:Disposições constitucionais processuais e exercícios',
'ML:Antropologia e legislação pericial|CTB:Arts. 20–23: competências dos órgãos|POR:Pronomes (1–3)',
'PEN:Concursos de crimes e pessoas|LEX:Exercícios comentados de execução penal (partes 1–2)',
'INF:Windows 10: ferramentas, aplicativos, discos, Explorer e arquivos|DH:Direitos humanos na CF e DUDH'],
4=>[
'RLM:Sequência e associação lógica|CON:CF arts. 6–11: direitos sociais|POR:Pronomes (4–5)',
'ADM:Organização administrativa e atos|PEN:Punibilidade, espécies de pena e aplicação',
'RLM:Verdades e mentiras; lógica de primeira ordem|PPE:Inquérito policial e exercícios',
'INF:Word: guias e recursos principais|LO:Lei 5.406/1969 (1–3)|CRI:Criminologia (4–6)',
'POR:Preposição e conjunção|PEN:Homicídio, feminicídio e vicaricídio'],
5=>[
'LEX:Exercícios comentados de execução penal (partes 3–4)|DH:Convenção Americana de Direitos Humanos (1–5)|RLM:Problemas aritméticos, geométricos e matriciais',
'ML:Traumatologia (1–3)|CON:CF arts. 18–24: Estado, União e competências',
'POR:Verbos (1–3)|PEN:Participação em suicídio, infanticídio e aborto',
'INF:PowerPoint: guias e apresentação|CTB:Arts. 26–41: circulação e conduta|PPE:Ação penal e exercícios',
'POR:Verbos (4–5), advérbios e interjeições|LEX:Crimes hediondos e crimes tributários'],
6=>[
'RLM:Conjuntos e operações|DH:Convenção contra tortura e Estatuto de Roma (1–4)|PEN:Lesões, periclitação e rixa',
'ADM:Poder de polícia e poderes administrativos|ML:Traumatologia (4–6)',
'POR:Termos essenciais da oração e exercícios|CON:CF arts. 25, 28–30: estados e municípios',
'INF:Excel: operadores, funções matemáticas, estatísticas e SE|PEN:Crimes contra honra e liberdade pessoal|LO:Lei 5.406/1969 (4–6)',
'RLM:Conjuntos numéricos, intervalos e produto cartesiano|PPE:Provas, corpo de delito, perícia e cadeia de custódia'],
7=>[
'POR:Termos integrantes e acessórios da oração|LEX:Interceptação telefônica e desarmamento (1–5)|RLM:Operações básicas (1–4)',
'DH:Carta das Nações Unidas (1–4)|CTB:Arts. 42–62: circulação e conduta',
'INF:Excel: data, hora, texto, busca, formatação condicional e gráficos|PEN:Inviolabilidade de domicílio, correspondência e segredos|POR:Período composto e exercícios',
'CRI:Criminologia (7–9)|CON:CF art. 37 (1–4)',
'PEN:Furto, roubo e extorsão|ML:Traumatologia (7–11)'],
8=>[
'POR:Concordância nominal e verbal|ADM:Agentes públicos e exercícios|RLM:Porcentagem e juros',
'LEX:Exercícios de desarmamento|DH:Crime organizado transnacional e Convenção Interamericana contra Tortura',
'INF:Correio eletrônico e mecanismos de pesquisa|PPE:Interrogatório, confissão, ofendido, testemunhas e reconhecimento|POR:Regência nominal e verbal',
'PEN:Usurpação, dano e apropriação indébita|CTB:Arts. 64–67-E, Res. 819 e arts. 80–90: circulação e sinalização',
'RLM:Razão, proporção e unidades de medida|CON:CF arts. 38–43: Administração Pública'],
9=>[
'POR:Crase e tipos de frase|PEN:Estelionato, fraudes, receptação e disposições gerais|INF:Navegadores, interface, atalhos e modo privado',
'LEX:Lei Maria da Penha|DH:Pacto de Direitos Civis e Políticos (1–5)',
'RLM:Geometria plana, Tales e semelhança de triângulos|ML:Lesão corporal e tanatologia|POR:Interpretação textual',
'PEN:Propriedade imaterial e dignidade sexual (cap. I, I-A e II)|LO:Lei 5.406/1969 (7–9)',
'PPE:Busca e apreensão; disposições gerais sobre prisão|CRI:Criminologia (10–12)'],
10=>[
'RLM:Polígonos, relações métricas e Pitágoras|CON:Funções essenciais à Justiça (1–5)|POR:Gêneros textuais e tipos de discurso',
'ADM:Responsabilidade estatal e serviços públicos|PEN:Crimes sexuais (cap. IV), incolumidade pública e paz pública',
'INF:Redes, protocolos, dispositivos, intranet e conexões|LEX:Lei de Drogas, arts. 1–47|POR:Significação, denotação e conotação',
'DH:Pacto de Direitos Econômicos, Sociais e Culturais e Convenção sobre Genocídio|CTB:Arts. 140–147 e 256–268: habilitação e penalidades',
'RLM:Trigonometria, áreas e plano cartesiano|PEN:Crimes contra a fé pública (cap. 1–3)'],
11=>[
'INF:Segurança da informação, autenticação e ameaças|ML:Cronotanatologia e direitos sobre cadáver|POR:Coesão, coerência e figuras de linguagem',
'PPE:Prisão preventiva e flagrante|CON:Estado de defesa e estado de sítio (1–5)',
'RLM:Análise combinatória (1–4)|LEX:Lei de Drogas, arts. 48–59, e organizações criminosas|PEN:Crimes contra a fé pública (cap. 4–5)',
'DH:PNDH, conselho e Agenda 2030|LO:Exercícios sobre Lei 5.406/1969',
'POR:Redação oficial (1–3)|CRI:Criminologia (13–15)'],
12=>[
'INF:Malware, ataques, antivírus e proteção|PEN:Crimes funcionais e de particulares contra a Administração|RLM:Probabilidade e estatística',
'ADM:Improbidade administrativa (1–6)|CTB:Arts. 269–279-A e 291–312: medidas e crimes',
'POR:Redação oficial (4–6)|ML:Sexologia (1–5)',
'PPE:Medidas cautelares e liberdade provisória|CON:Segurança pública (1–4)|LEX:Abuso de autoridade',
'PEN:Licitações, administração da Justiça e finanças públicas|DH:Direitos LGBTQIA+ e das crianças']
    ];
    $out=[];
    foreach($weeks as $week=>$days){
        foreach($days as $day=>$blocks){
            foreach(explode('|',$blocks) as $i=>$block){
                [$subject,$title]=explode(':',$block,2);
                $kind= $subject==='GER'?'orientação':(str_starts_with($title,'Exercícios')?'questões':'estudo');
                $id="w$week-d$day-$i";
                $out[$id]=['id'=>$id,'week'=>$week,'day'=>$day,'subject'=>$subject,'title'=>$title,'kind'=>$kind,'done'=>false,'date'=>null,'topic'=>''];
            }
        }
        $special = $week===12?['Simulado pré-edital','Correção do simulado','Revisão da semana']:['Revisão da semana','Questões e caderno de erros'];
        if($week===6) $special[]='Revisão acumulada das semanas 1–6';
        foreach($special as $i=>$title){
            $id="w$week-d5-$i";
            $out[$id]=['id'=>$id,'week'=>$week,'day'=>5,'subject'=>'GER','title'=>$title,'kind'=>'revisão','done'=>false,'date'=>null,'topic'=>''];
        }
    }
    return $out;
}
