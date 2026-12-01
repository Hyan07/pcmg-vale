# PCMG Estudos

Sistema particular para acompanhar a preparação para Investigador de Polícia I da PCMG. PHP 8.1+ com sessões e JSON, sem Composer, npm, banco SQL ou serviços externos. Interface responsiva em português.

## Funcionalidades

- Painel com progresso, horas, aproveitamento, tarefas do dia e pendências.
- Ciclo de 12 semanas com tarefas de segunda a sábado, pausa aos domingos, revisões e simulado final. Edite títulos, datas alternativas, vínculos e tarefas.
- Edital verticalizado com 186 tópicos iniciais em 12 disciplinas de prova. CTB é uma disciplina de estudo separada no cronograma, mas integra legislação extravagante no edital e relatórios.
- Marcação independente de teoria, questões e revisão; anotações e inclusão de novos tópicos.
- Registro de estudo com cronômetro, horas líquidas, questões, acertos, tipo, observações e vínculos opcionais ao edital e cronograma.
- Revisão espaçada: primeiro +1 dia após teoria, depois +7 e +30 dias após revisão; recorrência de 30 dias. Datas ajustáveis.
- Caderno de erros com edição, filtros e marcação de domínio.
- Registro de simulados de 70 questões, pontuação por disciplina e histórico.
- Relatórios por período, disciplina e últimos sete dias; exportação CSV e JSON de progresso.
- Conta individual, senha com hash, proteção CSRF, controle de tentativas de login e armazenamento privado com escrita atômica e bloqueio.

## Instalação na Hostinger ou outro Apache/PHP

1. Selecione PHP 8.1 ou superior (recomendado PHP 8.3/8.4) com sessões e JSON habilitados.
2. Faça o deploy dos arquivos deste repositório para a raiz web do domínio ou subdomínio, normalmente public_html. Não é necessário importar SQL.
3. Copie app/config.example.php para app/config.local.php. Edite a chave de instalação, usando uma chave aleatória com pelo menos 16 caracteres (sugestão: 32 bytes aleatórios), e opcionalmente a pasta privada absoluta.
4. Por padrão, a aplicação cria a pasta pcmg-estudos-data ao lado da raiz do projeto. Se o projeto estiver em subpasta dentro de public_html, indique explicitamente uma pasta fora de public_html. Garanta permissão de escrita para o PHP, sem expor arquivos privados no servidor web.
5. Abra o domínio por HTTPS. Informe a chave de instalação, seu nome e uma senha de pelo menos 12 caracteres. A instalação é encerrada quando a conta é criada.
6. Em Configurações, defina a segunda-feira de início do ciclo e suas metas. O padrão é a segunda-feira da semana corrente, 240 minutos/dia e 80% de acertos.
7. Remova a chave de instalação do config.local.php após criar a conta (não é necessário apagar a configuração de armazenamento).

Não envie app/config.local.php nem a pasta de armazenamento ao GitHub. Em um redeploy, preserve ambos. Use HTTPS e um domínio/subdomínio exclusivo sempre que possível. Caso a hospedagem não permita escrita fora da pasta pública, ajuste as permissões ou a configuração do servidor; não coloque os dados privados dentro de public_html.

## Desenvolvimento local

Na raiz do projeto:

    PCMG_SETUP_KEY="$(php -r 'echo bin2hex(random_bytes(24));')" php -r 'echo getenv("PCMG_SETUP_KEY"),PHP_EOL;'

Gere e guarde uma chave (ou configure app/config.local.php). Execute:

    PCMG_SETUP_KEY='SUA_CHAVE_ALEATORIA_COM_16_OU_MAIS' php -S 127.0.0.1:8080

Abra http://127.0.0.1:8080. A variável PCMG_STORAGE permite definir a pasta privada absoluta. O servidor embutido do PHP é apenas para desenvolvimento.

## Testes locais

    find . -name '*.php' -print0 | xargs -0 -n1 php -l
    php tests/smoke.php
    node --check assets/app.js

O teste cria dados isolados em uma pasta temporária, verifica a carga inicial, autenticação, marcações, cronograma, sessão de estudo, revisões, simulado e persistência e remove os arquivos temporários. Não usa os dados de produção.

## Backup e recuperação

Em Configurações, exporte o JSON sem credenciais e o CSV do histórico. O JSON exportado é para consulta e portabilidade; não há importação pela interface. Para recuperação integral, copie o arquivo state.json da pasta privada, incluindo as credenciais com hash, para um local seguro. Restaure somente com o sistema fora do ar, preservando as permissões 0600 e o caminho privado. Nunca publique o backup ou o arquivo de configuração. Se esquecer a senha e não possuir acesso ao sistema, a recuperação exige intervenção no armazenamento pelo administrador da hospedagem.

## Base de estudo

Referência histórica: edital 04/2024, FGV, Investigador de Polícia I. O conteúdo inicial foi organizado como uma taxonomia própria, inspirada nos dois materiais de estudo fornecidos: cronograma pré-edital de 12 semanas e edital verticalizado da Vale Concursos. Os títulos foram resumidos, não são uma transcrição integral, e os blocos de aulas são tarefas agrupadas. Nenhum PDF licenciado, credencial, questão de curso ou dado pessoal está incluído no repositório público. A distribuição histórica tem 70 questões: Português 10, RLM 6, Informática 8, Lei Orgânica 6, Administrativo 6, Constitucional 6, Penal 5, Processo Penal 5, Extravagante (incluindo CTB) 4, Direitos Humanos 4, Medicina Legal 5 e Criminologia 5.

O material original apresenta uma referência isolada a LC 129/2019 na semana 2, enquanto o edital verticalizado indica LC 129/2013; o cronograma digital usa a referência 129/2013, sem verificar a legislação atual. A aplicação não afirma que exista novo edital nem substitui a leitura do edital oficial. O mínimo histórico de 35 acertos não garante classificação.
