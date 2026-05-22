# Atemporal

> A história rápida e visual de qualquer coisa.

---

## O Projeto

**Atemporal** é uma plataforma de curadoria histórica que transforma curiosidade em experiência visual. Em vez de responder "desde quando existe X?" com um parágrafo seco, monta uma timeline navegável com contexto humano e comparações entre eras.

### Por que existe

Quando alguém pergunta *"desde quando existe o Linux?"*, hoje encontra:
- respostas curtas demais (o próprio Google já responde a data);
- artigos longos e técnicos (Wikipédia);
- conteúdo cansativo de ler.

O espaço que o Atemporal ocupa: **simplicidade, contexto e visual**.

### Diferenciais

- **Timelines visuais** em vez de texto corrido.
- **Contexto humano**: o que estava acontecendo no mundo na época.
- **Comparações inesperadas**: *"a Coca-Cola é mais antiga que o avião"*.
- **Conteúdo evergreen**: histórias que não envelhecem.

---

## O Desafio Técnico

Este repositório é a implementação do desafio da **Mentoria de Tech Leads**: construir um sistema com **Domain Model rico**, separação rigorosa de camadas e Unit of Work, evitando o anti-padrão Transaction Script.

A escolha do tema (Atemporal) substitui as opções genéricas do desafio (Todo List / Uber), mas mantém — e exercita melhor — todos os princípios exigidos.

### Principais Decisões Arquiteturais:                                                                                                                                                                              
- **Domain Model Puro:** A lógica de negócio reside no núcleo do domínio, protegida de dependências externas e frameworks.                                                                                          
- **Camadas (Driver/Domain/Persistence):** Separação clara entre a entrada de dados (Controllers/CLI), a regra de negócio e a persistência.                                                                         
- **Unit of Work:** Implementação de um padrão de consistência para garantir que transações complexas que envolvem múltiplos eventos históricos sejam atômicas.                                                     
- **Value Objects:** Uso de objetos de valor imutáveis para garantir a integridade de datas históricas e slugs.                                                                                                     
- **YAGNI & SOLID:** Abstrações feitas com parcimônia, focando no que gera valor real para o domínio core.                                

### Stack

- **PHP 8.3** + **Doctrine ORM 3** (DataMapper, mappings em XML)
- **PHPUnit 11** para testes
- **Docker** para isolar ambiente
- *Próximas fases*: Laravel (Driver HTTP/CLI) + Vue 3/Nuxt (frontend)

---

## Arquitetura em Camadas

```
src/
├── Domain/             # Regras de negócio. Zero dependência de framework.
│   ├── Shared/         # Value Objects reutilizáveis
│   ├── Timeline/       # TimelineEvent (entity filha)
│   └── Topic/          # Topic (aggregate root) + TopicRepository (interface)
│
├── Persistence/        # Adaptadores de persistência
│   ├── InMemory/       # Implementação em memória (testes e desenvolvimento)
│   └── Doctrine/       # Implementação Doctrine (produção)
│
└── Infrastructure/     # Bootstrap de frameworks
    └── Doctrine/       # EntityManagerFactory + custom types

config/doctrine/mappings/   # XML — mantém domínio sem anotações de ORM
```

**Princípio:** o domínio define **interfaces** (`TopicRepository`, `UnitOfWork`); a persistência **as implementa**. O domínio não conhece Doctrine.

---

## O que o desafio pedia, e como foi cumprido

### ✅ Domain Model (não Transaction Script)

Toda regra de negócio vive nas próprias entidades, não em "services" anêmicos.

```php
$topic->publish();        // valida que existem eventos antes de publicar
$topic->addEvent(...);    // bloqueia se o topic estiver arquivado
$topic->archive();        // torna o agregado imutável
```

Nenhuma classe `HistoryService` gigante orquestrando flags.

### ✅ Value Objects imutáveis

Quatro VOs com **construtor privado** + **factory estática** + **campos `readonly`**:

| VO | Garante |
|---|---|
| `Slug` | URL-safe (lowercase, dígitos, hífens), único, ≤ 80 chars |
| `HistoricalDate` | Ano positivo, suporta AC (`beforeChrist`) e DC (`afterChrist`), rejeita futuro |
| `ContentSnippet` | Texto entre 3 e 280 chars, whitespace normalizado |
| `TimelineEventId` | UUID v4 válido |

```php
HistoricalDate::afterChrist(1991);   // OK
HistoricalDate::afterChrist(3000);   // InvalidArgumentException — futuro
HistoricalDate::beforeChrist(500);   // OK, signedYear() == -500
```

### ✅ Encapsulamento real

- Sem `public $property`.
- Sem setters.
- Estado interno (`Topic::$events`) é **privado** e só muda via métodos de intenção (`addEvent`, `removeEvent`, `publish`, `archive`).
- Crianças do agregado (`TimelineEvent`) **só nascem pelo agregado** — `new TimelineEvent(...)` exige o `Topic` pai, então o aggregate root é a única porta de criação.

### ✅ Unit of Work

`UnitOfWork` é uma **interface** com duas implementações:

- **`InMemoryUnitOfWork`** — agenda saves/removes, faz snapshot do repo, e rollback restaura o snapshot se algo falhar.
- **`DoctrineUnitOfWork`** — envolve `EntityManager::wrapInTransaction` + `flush()` para atomicidade real no banco.

A camada de aplicação **só conhece a interface** — pode trocar implementação sem mudar uma linha de controller.

```php
$uow->registerSave($topic);   // agenda
$uow->registerSave($topic2);  // agenda
$uow->commit();               // tudo persiste em UMA transação, ou nada persiste
```

### ✅ YAGNI aplicado com critério

Interfaces foram criadas **quando o segundo caso real apareceu**, não antes:
- `TopicRepository` virou interface só ao criar a segunda implementação (Doctrine).
- `UnitOfWork` virou interface só ao criar a segunda implementação.
- Nada de `IService`, `AbstractFactory`, `Strategy` especulativos.

### ✅ Cobertura de testes

```
PHPUnit 11.5
OK (43 tests, 64 assertions)
```

- **Unitários** (`tests/Unit/`): cobrem invariantes de cada VO e do agregado isoladamente, sem framework.
- **Integração** (`tests/Integration/`):
  - `InMemoryUnitOfWork` — atomicidade, rollback, conflito save/remove.
  - `DoctrineUnitOfWork` + `DoctrineTopicRepository` em **SQLite in-memory** — round-trip completo com hidratação dos VOs.

---

## Decisões Arquiteturais Defensáveis

| Decisão | Por quê |
|---|---|
| Doctrine (não Eloquent) | Eloquent é ActiveRecord — obriga a entidade a herdar `Model` e quebra Domain Model. Doctrine é DataMapper: entidades POPO puras. |
| Mappings em XML (não atributos) | Atributos PHP fazem o domínio importar `Doctrine\ORM\Mapping`. XML separado mantém o domínio 100% livre de framework. |
| `HistoricalDate` como **embeddable** | Vira 4 colunas (`year`, `era`, `month`, `day`) — habilita queries por ano direto no SQL (necessário para o futuro card *"Enquanto isso, no mesmo ano..."*). |
| `Slug` e `ContentSnippet` como **custom types** | Doctrine converte VARCHAR ↔ VO transparentemente — nunca volta `string` crua, sempre o tipo certo. |
| SQLite in-memory para testes | Roda em ms, zero setup de container. Doctrine abstrai o dialeto; Postgres entra apenas na produção. |

---

## Como rodar

```bash
make build           # constrói imagem Docker (uma vez)
make composer ARGS=install
make test            # roda toda a suíte
```

---

## Roadmap

- ✅ **Fase 1** — Domínio puro + Value Objects + testes unitários
- ✅ **Fase 2** — Persistência em memória + UnitOfWork + integração
- ✅ **Fase 3** — Doctrine ORM + custom types + UnitOfWork real
- ⏳ **Fase 4** — Laravel (HTTP Controller + CLI Import) + regra de negócio *"Enquanto isso..."*
- ⏳ **Fase 5** — Vue 3 / Nuxt — Timeline visual com SSR para SEO
