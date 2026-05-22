# Roteiro de Apresentação — Atemporal

> Discurso para apresentar ao mentor. Cada bloco é uma fala curta. Abra o arquivo indicado entre parênteses na hora de falar.

---

## 1. Objetivo do projeto (~30s)

> "O objetivo desse projeto é construir um sistema que transforma curiosidade histórica em experiência visual. Em vez de só responder *desde quando existe o Linux*, ele monta uma timeline navegável, com contexto humano e comparações entre eras. O Google e a Wikipédia já cobrem a resposta seca; o espaço que esse projeto ocupa é a **simplicidade visual**.
>
> Mas o foco da apresentação de hoje não é o produto — é a arquitetura por trás dele. Eu peguei esse projeto justamente porque ele é simples o suficiente para não esconder decisões técnicas atrás de complexidade de negócio."

---

## 2. A escolha arquitetural (~30s)

> "Segui rigorosamente o padrão **Domain Model**, separando o sistema em três camadas — Domínio, Persistência e Driver. O ponto principal é que o **domínio não conhece nenhum framework**. Nem Laravel, nem Doctrine, nem banco. Ele é PHP puro.
>
> A regra que eu segui o tempo todo: *se eu apagar a pasta `vendor/`, o domínio ainda compila*. Isso garante que a lógica de negócio nunca vai estar refém de uma escolha de infraestrutura."

**Mostrar:** estrutura de pastas (`src/`).

---

## 3. A entidade — Topic (~1 min)

**Abrir:** `src/Domain/Topic/Topic.php`

> "Essa é minha entidade raiz, o `Topic`. Ela representa um assunto — Linux, café, qualquer coisa que tenha história. Repara em três coisas:
>
> **Primeiro**: não tem nenhum `public $title`. Todos os campos são privados. O estado só muda através de métodos que descrevem **intenção** — `publish`, `archive`, `addEvent`, `removeEvent`. Isso é encapsulamento de verdade.
>
> **Segundo**: as regras de negócio estão **dentro da entidade**, não em algum `TopicService` flutuando por aí. Olha o método `publish`" *(rolar até `publish()`)*: *"ele garante que não publica um tópico vazio e que arquivado não volta a ser publicado. Esse tipo de regra precisa morar onde o dado mora — senão vira Transaction Script.
>
> **Terceiro**: o método `addEvent` é a única forma de criar um `TimelineEvent`. O construtor do `TimelineEvent` exige um `Topic` no parâmetro. Ou seja, criança não nasce órfã — só o agregado pai pode criar filho. Isso é o que o DDD chama de **Aggregate Root**."

---

## 4. O Value Object — guardando integridade (~1 min)

**Abrir:** `src/Domain/Shared/HistoricalDate.php`

> "Aqui está um dos Value Objects que eu mais gosto: o `HistoricalDate`. Ele resolve um problema real — datas históricas não cabem em `DateTime`, porque `DateTime` não entende ano antes de Cristo direito.
>
> Repara que ele tem **construtor privado**. Não dá para fazer `new HistoricalDate(...)` em lugar nenhum do código. Só dá para chegar nele por duas portas: `afterChrist` ou `beforeChrist`.
>
> E olha o que acontece nessas portas" *(rolar até `create()`)*: *"ano zero é rejeitado, ano no futuro é rejeitado, mês inválido é rejeitado. **Não existe HistoricalDate inválido na memória**. Se a instância existe, ela está correta. Essa é a essência do Value Object.
>
> Todos os campos são `readonly`, então depois de criado ninguém muda. Comparações são por valor — `isSameYearAs`, `isBefore`. Sem id, sem ciclo de vida. É só um valor."

**Mostrar de relance:** `Slug.php` e `ContentSnippet.php` — *"o mesmo padrão: construtor privado, validação na factory, campos readonly. Cada um guardando uma invariante específica."*

---

## 5. A camada de persistência e o Unit of Work (~1 min)

**Abrir:** `src/Persistence/UnitOfWork.php`

> "Essa é a interface do meu Unit of Work. A camada de aplicação **só conhece essa interface** — quatro métodos: `registerSave`, `registerRemoval`, `commit`, `rollback`.
>
> Por que isso importa? Porque eu tenho **duas implementações**."

**Abrir:** `src/Persistence/InMemory/InMemoryUnitOfWork.php`

> "Essa primeira é em memória. Ela funciona com snapshot — quando dou commit, se algo falha no meio, ela restaura o estado anterior do repositório. Atomicidade real, sem banco."

**Abrir:** `src/Persistence/Doctrine/DoctrineUnitOfWork.php`

> "Essa segunda usa Doctrine por baixo. O `commit` envolve as operações em `wrapInTransaction` do EntityManager — uma transação SQL real, BEGIN/COMMIT/ROLLBACK.
>
> O ponto é: **o controller não muda**. Posso plugar uma ou outra. Isso é Ports & Adapters na prática — o Unit of Work é a porta; InMemory e Doctrine são adaptadores.
>
> E uma decisão consciente: eu **só criei a interface depois que existiam duas implementações reais**. Antes disso, era YAGNI. Não crio abstração especulativa."

---

## 6. Por que Doctrine e não Eloquent (~30s)

> "Sobre a escolha do ORM: Laravel oferece Eloquent, mas Eloquent é ActiveRecord — ele obriga a entidade a herdar de `Model`, com setters mágicos, getters mágicos. Isso quebra Domain Model.
>
> Doctrine é DataMapper. Minhas entidades são POPOs — objetos PHP puros, sem herdar de nada. E o mapeamento está em **XML, fora do domínio**" *(mostrar pasta `config/doctrine/mappings/`)* *"justamente para que nem mesmo um `#[Entity]` polua a entidade."*

---

## 7. Testes — provando que funciona (~30s)

**Rodar:** `make test`

> "43 testes passando — unit e integração.
>
> Os unitários testam cada Value Object e a entidade isoladamente, sem nenhum framework carregado.
>
> Os de integração têm duas frentes: um valida o Unit of Work em memória, outro sobe um Doctrine de verdade com SQLite in-memory e faz round-trip — salva um Topic com eventos, limpa o EntityManager, busca de novo, e verifica que tudo voltou hidratado nos tipos certos. Isso é o que prova que minha camada de persistência funciona: não é só código bonito, é código que persiste e recupera de verdade."

---

## 8. Fechamento (~20s)

> "Resumindo as decisões que eu defendo:
>
> 1. **Domínio puro** — zero framework.
> 2. **Value Objects imutáveis** — impossível existir em estado inválido.
> 3. **Aggregate Root** controla o ciclo de vida das entidades filhas.
> 4. **Unit of Work como interface** — duas implementações intercambiáveis.
> 5. **YAGNI honesto** — interface só apareceu quando o segundo caso real apareceu.
>
> O que vem a seguir é colocar o Laravel como Driver de entrada — Controller HTTP e comando CLI — e o Vue na frente. Mas a arquitetura já está pronta para receber isso sem reescrever o núcleo."

---

## Dicas práticas

- **Tempo total**: ~5 min. Se cortar o item 6, fecha em 4 min.
- **Ordem dos arquivos abertos**: `Topic.php` → `HistoricalDate.php` → `UnitOfWork.php` → (alternar entre as duas implementações) → terminal com `make test`.
- **Se o mentor interromper** perguntando *"por que não fez X?"*, a resposta padrão é: *"essa decisão foi YAGNI naquele momento; quando aparecer o caso real, eu refatoro com confiança porque o domínio está isolado."*
- **Frase de bolso** para quando travar: *"o princípio aqui é: dependências apontam pra dentro — o domínio nunca depende da infraestrutura, é a infraestrutura que depende do domínio."*
