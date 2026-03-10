# Decyzje architektoniczne

## DDD (Domain-Driven Design)

Projekt oparty o DDD ze względu na naturę domeny — produkt z ceną, historią cen, statusami i zdarzeniami domenowymi to 
klasyczny przypadek gdzie logika biznesowa powinna żyć w modelu domenowym, a nie w kontrolerach czy serwisach infrastrukturalnych.


Podział na warstwy:
- **Domain** (`Entity`, `ValueObject`, `Enum`, `Event`) — czysta logika biznesowa, zero zależności od frameworka (poza atrybutami Doctrine do mapowania)
- **Application** (`Service`, `DTO`, `EventHandler`) — orkiestracja przypadków użycia, walidacja, dispatch eventów
- **Infrastructure** (`Repository`) — implementacja persystencji przez Doctrine

Korzyści w tym projekcie:
- `Money` jako Value Object wymusza poprawność cen na poziomie typu — nie da się stworzyć ceny z ujemną kwotą
- Encja `Product` sama zarządza swoim stanem (soft delete, historia cen) zamiast rozrzucać tę logikę po serwisach
- Eventy domenowe (`ProductPriceChanged`) wynikają naturalnie z operacji na encji, a nie z ifów w kontrolerze
- Łatwe testowanie — warstwa domenowa nie wymaga bazy danych ani kontenera DI

## Money Pattern (grosze)

Ceny przechowywane jako `int` w groszach/centach (`Money` Value Object). Eliminuje problemy z precyzją float.
Konwersja: `Money::fromDecimal('49.99', Currency::PLN)` → `4999`. Wyświetlanie: `$money->toDecimal()` → `'49.99'`.

Doctrine Embeddable mapuje `amount` (int) i `currency` (string) bezpośrednio w tabeli produktu.

## Zdarzenia domenowe

`ProductPriceChanged` emitowane przez `ProductService::update()` przy każdej zmianie ceny.
Dispatch przez Symfony Messenger (transport `sync`). Handler (`ProductPriceChangedHandler`) loguje zdarzenie.

## Optimistic Locking

Pole `version` w encji `Product`. Klient wysyła `version` w PATCH — jeśli się nie zgadza, dostaje 409 Conflict.
Jeśli `version` nie jest wysłany, lock się nie odpala.

## Soft Delete

Produkt nie jest usuwany z bazy — `DELETE` ustawia `status = deleted`. Usunięte produkty nie pojawiają się na liście i zwracają 404 przy próbie edycji.

## Symfony Serializer

 Grupy normalizacji: `product:list`, `product:detail`.

## Testy

Unit testy pokrywają kluczowe ścieżki:
- `MoneyTest` — konwersja grosze↔decimal, walidacja
- `ProductServiceTest` — tworzenie, duplikat SKU (409), event dispatch przy zmianie ceny, soft delete, blokada edycji usuniętego produktu
- `ProductPriceChangedHandlerTest` — handler loguje event

Repozytorium mockowane przez PHPUnit — testy nie wymagają bazy danych.

