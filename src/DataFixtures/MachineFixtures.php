<?php

namespace App\DataFixtures;

use App\Entity\Machine;
use App\Entity\Muscle;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class MachineFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        // 1. PRECYZYJNY SŁOWNIK ANATOMICZNY
        $musclesData = [
            'Klatka piersiowa - góra',
            'Klatka piersiowa - środek',
            'Klatka piersiowa - dół',
            'Barki - przód',
            'Barki - bok',
            'Barki - tył',
            'Najszerszy grzbietu',
            'Górna część pleców',
            'Prostownik grzbietu',
            'Kaptur',
            'Biceps',
            'Triceps - głowa długa',
            'Triceps - głowa boczna',
            'Triceps - głowa przyśrodkowa',
            'Przedramiona - zginacze (przód)',
            'Przedramiona - prostowniki (tył)',
            'Czworogłowy uda',
            'Tył uda (Kulszowo-goleniowe)',
            'Pośladki',
            'Przywodziciele',
            'Odwodziciele',
            'Łydki',
            'Prosty brzucha',
            'Skośne brzucha',
            // Grupy ogólne (zostawione do czasu sprawdzenia generatora planów)
            'Plecy',
            'Nogi',
            'Brzuch',
        ];

        $muscleRepo = $manager->getRepository(Muscle::class);
        $muscleEntities = [];

        foreach ($musclesData as $name) {
            $muscle = $muscleRepo->findOneBy(['name' => $name]);
            if (!$muscle) {
                $muscle = new Muscle();
                $muscle->setName($name);
                $manager->persist($muscle);
            }
            $muscleEntities[$name] = $muscle;
        }

        // --- MASZYNY I ĆWICZENIA (Baza Wiedzy) ---
        $machinesList = [
            [
                'name' => 'Fly',
                'description' => 'Usiądź na maszynie i oprzyj plecy płasko o oparcie. Chwyć uchwyty z ramionami rozłożonymi na boki, zachowując lekko ugięte łokcie. Płynnym ruchem przyciągnij uchwyty do siebie przed klatkę piersiową, mocno napinając mięśnie. Powoli i pod pełną kontrolą wróć do pozycji wyjściowej.',
                'tips' => 'Przez cały czas trwania ruchu utrzymuj klatkę piersiową wypchniętą do przodu, a łopatki ściągnięte i przylegające do oparcia. Unikaj całkowitego prostowania rąk w stawach łokciowych.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Barki - przód'],
                'image_prefix' => 'fly',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Lat Pulldown',
                'description' => 'Ściąganie drążka wyciągu górnego na maszynie w siadzie. Ćwiczenie budujące szerokość i grubość mięśni grzbietu, zapewniające stabilną i kontrolowaną trajektorię ruchu.',
                'tips' => 'Prowadź ruch łokciami w dół i nieznacznie do przodu, ściągając łopatki. Unikaj nadmiernego odchylania tułowia w tył.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'vertical_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Biceps', 'Górna część pleców'],
                'image_prefix' => 'lat_pulldown',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Rear Delt',
                'description' => 'Usiądź przodem do maszyny, opierając klatkę piersiową stabilnie o poduszkę. Chwyć uchwyty przed sobą, zachowując ramiona delikatnie ugięte w łokciach (pozycja startowa). Płynnym ruchem odwiedź ramiona na zewnątrz i w tył po szerokim łuku, aż dłonie znajdą się na wysokości barków (pozycja końcowa). Kontrolując ciężar, powoli wróć do pozycji wyjściowej.',
                'tips' => 'Utrzymuj stały, delikatny kąt zgięcia w łokciach. Nie używaj pędu tułowia, praca ma wychodzić wyłącznie z tylnego aktonu barków.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - tył',
                'secondary' => ['Górna część pleców', 'Kaptur'],
                'image_prefix' => 'rear_delt',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Leg Press',
                'description' => 'Usiądź na maszynie, opierając plecy i głowę o oparcie. Umieść stopy płasko na platformie na szerokość barków. Złap za boczne uchwyty, aby ustabilizować tułów. Płynnym ruchem wypchnij platformę, prostując nogi (nie blokuj kolan), a następnie powoli, kontrolując ciężar, ugnij nogi wracając do pozycji startowej z kolanami blisko tułowia.',
                'tips' => 'Zawsze utrzymuj całe stopy na platformie (nie odrywaj pięt) i pilnuj, aby dolny odcinek pleców stale przylegał do oparcia.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Łydki'],
                'image_prefix' => 'leg_press',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Uginanie nóg leżąc na maszynie',
                'description' => 'Połóż się przodem na maszynie i zaprzyj dolną część łydek pod wałkiem. Płynnym ruchem ugnij nogi w kolanach, przyciągając wałek w stronę pośladków, a następnie w kontrolowany sposób wróć do pozycji wyjściowej.',
                'tips' => 'Utrzymuj miednicę mocno dociśniętą do ławki przez cały zakres ruchu. Zapobiegnie to unoszeniu bioder i przenoszeniu napięcia na odcinek lędźwiowy, maksymalizując izolację dwugłowych uda.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Tył uda (Kulszowo-goleniowe)',
                'secondary' => ['Łydki', 'Pośladki'],
                'image_prefix' => 'prone_leg_curl',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Wyciskanie nad głowę na maszynie siedząc (zbieżne)',
                'description' => 'Usiądź stabilnie na maszynie, opierając plecy o oparcie. Chwyć uchwyty na wysokości barków. Wypchnij ciężar płynnie w górę, prostując ramiona, aż uchwyty zbiegną się nad głową. Następnie w kontrolowany sposób opuść ramiona do pozycji wyjściowej.',
                'tips' => 'Utrzymuj stabilną pozycję tułowia, unikając wyginania odcinka lędźwiowego. Łokcie prowadź lekko przed linią tułowia, aby zoptymalizować pracę mięśni naramiennych i chronić stawy.',
                'category' => 'Barki',
                'mechanicType' => 'compound',
                'movementPattern' => 'overhead_press',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - przód',
                'secondary' => ['Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa', 'Klatka piersiowa - góra', 'Kaptur'],
                'image_prefix' => 'converging_shoulder_press',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Maszyna na przywodziciele (Adductor Machine In)',
                'description' => 'Usiądź na maszynie, stabilnie opierając plecy o oparcie. Umieść wewnętrzną część ud na poduszkach oporowych, a stopy na przeznaczonych do tego podpórkach. Płynnym ruchem przyciągnij uda do siebie do środka, pokonując opór maszyny, po czym powoli wróć do szerokiego ustawienia wyjściowego.',
                'tips' => 'Ruch powrotny (ekscentryczny) wykonuj powoli i pod pełną kontrolą. Nie pozwól, aby ciężar gwałtownie opadł, utrzymując ciągłe napięcie mięśni.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Przywodziciele',
                'secondary' => [],
                'image_prefix' => 'adductor_machine_in',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Podciąganie z asystą (Chin Assist)',
                'description' => 'Uklęknij na platformie maszyny, chwytając górne drążki nachwytem. Utrzymując proste plecy, podciągnij się siłą mięśni grzbietu, aż broda znajdzie się na wysokości uchwytów, a następnie powoli opuść ciało do pełnego wyprostu ramion.',
                'tips' => 'Kontroluj ruch opuszczania i nie pozwól, aby platforma gwałtownie opadła. Skup się na pracy łopatek, ściągając je w dół i do siebie podczas podciągania.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'vertical_pull',
                'loadType' => Machine::LOAD_ASSISTED,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Biceps', 'Górna część pleców', 'Przedramiona - zginacze (przód)', 'Prosty brzucha'],
                'image_prefix' => 'chin_assist',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Dipy z asystą (Dip Assist)',
                'description' => 'Uklęknij na ruchomej platformie maszyny, chwytając dolne poręcze neutralnym chwytem. Przyjmij pozycję wyjściową z ramionami w pełni wyprostowanymi, a następnie powoli i kontrolowanie opuszczaj ciało, uginając łokcie do kąta około 90 stopni, po czym dynamicznym ruchem wyciśnij się w górę, prostując ramiona.',
                'tips' => 'Prowadź łokcie blisko tułowia, aby mocniej zaangażować triceps i chronić stawy barkowe. Unikaj pełnego blokowania łokci w najwyższym punkcie, utrzymując stałe napięcie mięśniowe.',
                'category' => 'Ramiona',
                'mechanicType' => 'compound',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_ASSISTED,
                'primary' => 'Triceps - głowa przyśrodkowa',
                'secondary' => ['Triceps - głowa boczna', 'Klatka piersiowa - dół', 'Barki - przód', 'Prosty brzucha'],
                'image_prefix' => 'dip_assist',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Go Series Abdominal',
                'description' => 'Usiądź na siedzisku maszyny i wsuń stopy pod dolne wałki oporowe. Złap dłońmi górne uchwyty. Wykonaj wydech i płynne spięcie mięśni brzucha, przyciągając klatkę piersiową do miednicy, pociągając za sobą ruchome ramię maszyny. Powoli i pod pełną kontrolą wróć do pozycji wyjściowej, wykonując wdech.',
                'tips' => 'Ruch powinien być inicjowany i kontrolowany wyłącznie z mięśni brzucha. Unikaj ciągnięcia ciężaru samymi ramionami. Utrzymuj stałe napięcie mięśniowe przez całą fazę ekscentryczną.',
                'category' => 'Brzuch',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Prosty brzucha',
                'secondary' => ['Skośne brzucha'],
                'image_prefix' => 'go_series_abdominal',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Wyciskanie na maszynie typu Chest Press',
                'description' => 'Wielostawowe ćwiczenie klatki piersiowej wykonywane w pozycji siedzącej z lekko odchylonym oparciem oraz torem ruchu prowadzącym dłonie do przodu i lekko do wewnątrz. Ruch rozpoczyna się z ugiętymi łokciami i klatką piersiową w pozycji rozciągnięcia, a kończy wypychaniem uchwytów po łuku zbieżnym do niemal pełnego wyprostu ramion i mocnego dopięcia mięśni piersiowych.',
                'tips' => 'Nie odrywaj pleców ani barków od oparcia podczas końcowego dopięcia w pozycji zbieżnej, aby utrzymać stabilność obręczy barkowej i pełne napięcie mięśni piersiowych.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Klatka piersiowa - góra', 'Barki - przód', 'Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa'],
                'image_prefix' => 'chest_press_machine',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Prostowanie nóg na maszynie siedząc Leg Extension',
                'description' => 'Usiądź na maszynie, dociskając plecy do oparcia. Umieść dół goleni za wałkiem oporowym, a dłonie na bocznych uchwytach. Płynnym ruchem wyprostuj nogi w stawach kolanowych, unosząc wałek do góry, a następnie w kontrolowany sposób opuść ciężar powracając do pozycji wyjściowej.',
                'tips' => 'Utrzymuj stabilny tułów i nie odrywaj pośladków od siedziska. Skup się na pełnej kontroli ciężaru w fazie ekscentrycznej (opuszczania), unikając swobodnego opadania ramienia maszyny.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => [],
                'image_prefix' => 'leg_extension_machine',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Uginanie ramion na modlitewniku',
                'description' => 'Usiądź na ławce, opierając klatkę piersiową i tył ramion (tricepsy) stabilnie na poduszce modlitewnika. Chwyć sztangę podchwytem. Płynnym ruchem ugnij przedramiona, unosząc ciężar w stronę barków, a następnie w kontrolowany sposób opuść sztangę aż do pełnego wyprostu ramion.',
                'tips' => 'Podczas całego ruchu nie odrywaj łokci ani ramion od poduszki. Ruch powinien izolować biceps – unikaj pomagania sobie balansem tułowia.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'arm_curl_preacher',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie sztangi na ławce poziomej',
                'description' => 'Połóż się płasko na ławce, opierając stopy stabilnie na podłożu lub podestach. Chwyć sztangę nachwytem nieco szerzej niż rozstaw barków. Zdejmij ciężar ze stojaków. Kontrolując ruch, powoli opuść sztangę do środkowej części klatki piersiowej, a następnie dynamicznie wyciśnij ją w górę aż do pełnego wyprostu ramion.',
                'tips' => 'Zadbaj o stabilną pozycję poprzez ściągnięcie łopatek do siebie i w dół (retrakcja i depresja). Nie odrywaj pośladków od ławki i unikaj sprężynującego odbijania sztangi od klatki piersiowej w dolnej fazie ruchu.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna'],
                'image_prefix' => 'flat_bench_press',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie sztangi na ławce skośnej dodatniej',
                'description' => 'Połóż się na ławce skośnej (około 30-45 stopni), opierając stopy stabilnie na podłożu. Chwyć sztangę nachwytem nieco szerzej niż rozstaw barków. Zdejmij ciężar ze stojaków i trzymaj go nad górną częścią klatki piersiowej. Kontrolując ruch, powoli opuść sztangę w okolice obojczyków (górna część klatki), a następnie dynamicznie wyciśnij ją w górę, prostując ramiona.',
                'tips' => 'Zadbaj o mocne ściągnięcie łopatek do tyłu i w dół przez cały czas trwania ćwiczenia. Unikaj odbijania gryfu od klatki piersiowej i dbaj o to, by łokcie nie rozchodziły się nadmiernie w stronę głowy – powinny być prowadzone lekko do wewnątrz.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - góra',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna'],
                'image_prefix' => 'incline_bench_press',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie sztangi na ławce skośnej ujemnej',
                'description' => 'Zajmij pozycję na ławce skośnej ujemnej, blokując stopy i podudzia za wałkami oporowymi. Połóż się, chwyć sztangę nachwytem nieco szerzej niż rozstaw barków i zdejmij ją ze stojaków. Powoli, kontrolowanym ruchem opuść sztangę do dolnej części klatki piersiowej, a następnie dynamicznie wyciśnij ją w górę do pełnego wyprostu ramion.',
                'tips' => 'Pamiętaj o ciągłym ściągnięciu łopatek i nie odrywaj bioder ani pleców od ławki. Wyciskaj ciężar w naturalnej, lekko łukowatej płaszczyźnie, nie blokując gwałtownie łokci w najwyższym punkcie.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - dół',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna'],
                'image_prefix' => 'decline_bench_press',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wykop na maszynie do pośladków',
                'description' => 'Zajmij pozycję na maszynie, opierając przedramiona na poduszkach i chwytając za uchwyty. Umieść stopę jednej nogi na ruchomej platformie/ramieniu wahadłowym, a nogę podporową postaw stabilnie na dolnej platformie. Oprzyj biodra o poduszkę przednią. Płynnym ruchem wypchnij stopę w tył i lekko w górę, prostując nogę, a następnie w kontrolowany sposób powróć do pozycji wyjściowej.',
                'tips' => 'Ruch powinien być inicjowany wyłącznie przez pośladek i dwugłowy uda – unikaj rotacji w biodrach oraz nadmiernego wyginania dolnego odcinka pleców (odcinka lędźwiowego). Skup się na pełnym napięciu mięśnia w fazie maksymalnego wyprostu.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_UNILATERAL,
                'primary' => 'Pośladki',
                'secondary' => ['Tył uda (Kulszowo-goleniowe)'],
                'image_prefix' => 'glute_machine',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Incline Lever Row',
                'description' => 'Oprzyj klatkę piersiową stabilnie o skośną poduszkę, a stopy zaprzyj o dolne platformy. Chwyć uchwyty i płynnym ruchem przyciągnij je w stronę tułowia, prowadząc łokcie blisko ciała i mocno ściągając łopatki. Wróć do pozycji wyjściowej, w pełni kontrolując opuszczanie ciężaru.',
                'tips' => 'Przez cały czas trwania ruchu utrzymuj klatkę piersiową przyklejoną do oparcia. Inicjuj pracę z mięśni grzbietu, zapobiegając szarpaniu ciężarem.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Kaptur', 'Biceps', 'Barki - tył'],
                'image_prefix' => 'incline_lever_row',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wypychanie nóg na suwnicy pod kątem 45 stopni',
                'description' => 'Usiądź na maszynie, opierając plecy i pośladki o oparcie. Stopy ułóż na platformie na szerokość barków. Odblokuj ciężar i powoli opuszczaj platformę, zginając kolana do kąta około 90 stopni. Następnie kontrolowanym ruchem wypchnij ciężar do pozycji wyjściowej, nie blokując całkowicie kolan.',
                'tips' => 'Przez cały czas trwania ruchu pilnuj, aby dolny odcinek pleców mocno przylegał do oparcia. Upewnij się również, że pięty nie odrywają się od platformy podczas opuszczania ciężaru.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Łydki'],
                'image_prefix' => '45_degree_leg_press',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Hack Przysiad na maszynie (Hack Squat)',
                'description' => 'Oprzyj plecy o oparcie maszyny, a barki umieść pod poduszkami oporowymi. Ustaw stopy na platformie na szerokość barków, lekko skierowane na zewnątrz. Odblokuj zabezpieczenia i kontrolowanym ruchem obniżaj pozycję, zginając kolana, aż uda znajdą się co najmniej równolegle do platformy. Następnie, odpychając się całą powierzchnią stóp, dynamicznie wróć do pozycji wyjściowej.',
                'tips' => 'Przez cały czas trwania ruchu utrzymuj całe plecy płasko oparte o oparcie maszyny, nie odrywając bioder ani lędźwi. Kontroluj, aby kolana nie schodziły się do środka ani nie odrywały się pięty podczas opuszczania ciężaru.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Łydki'],
                'image_prefix' => 'hack_squat',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wiosłowanie na wyciągu dolnym w siadzie',
                'description' => 'Usiądź na siedzisku i oprzyj stopy o platformę z lekko ugiętymi kolanami. Chwyć rączkę wyciągu (np. uchwyt V) i wyprostuj plecy. Z pozycji z wyprostowanymi rękami przyciągnij uchwyt do brzucha, prowadząc łokcie blisko tułowia i ściągając łopatki. Wróć do pozycji wyjściowej powolnym, kontrolowanym ruchem.',
                'tips' => 'Trzymaj klatkę piersiową wypchniętą do przodu i nie garb się. Unikaj nadmiernego bujania tułowiem; ruch powinien wychodzić głównie z pracy mięśni grzbietu i rąk.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Kaptur', 'Biceps', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'low_row',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Ściąganie linki wyciągu górnego w dół (Rope Triceps Pressdown)',
                'description' => 'Stań przodem do wyciągu górnego ze stopami rozstawionymi na szerokość barków, lekko pochyl tułów w przód z zachowaniem neutralnej krzywizny kręgosłupa, napnij mięśnie brzucha i chwyć linkę wyciągu chwytem neutralnym z łokciami utrzymywanymi blisko boków tułowia. Rozpocznij z ugiętymi łokciami oraz końcówkami linki na wysokości klatki piersiowej, a następnie wyprostuj ramiona w dół wzdłuż tułowia, lekko rozsuwając końcówki linki na zewnątrz w dolnej fazie ruchu aż do pełnego napięcia tricepsów bez wysuwania łokci do przodu lub bujania tułowiem, po czym powoli wróć do pozycji wyjściowej.',
                'tips' => 'Utrzymuj stałe położenie łokci blisko boków ciała przez cały zakres ruchu i unikaj pochylania się całym ciałem nad linkę oraz szarpania ciężarem.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa boczna',
                'secondary' => ['Triceps - głowa przyśrodkowa', 'Triceps - głowa długa', 'Barki - przód', 'Prosty brzucha'],
                'image_prefix' => 'triceps_pressdown_rope',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Wiosłowanie na maszynie w siadzie (Seated Row)',
                'description' => 'Usiądź na siedzisku, opierając stopy na platformach, a klatkę piersiową mocno dociśnij do poduszki oporowej. Chwyć rączki maszyny przy wyprostowanych ramionach. Inicjując ruch z mięśni grzbietu, przyciągnij uchwyty w stronę tułowia, prowadząc łokcie blisko ciała i mocno ściągając łopatki. Następnie powoli, kontrolując ciężar, wróć do pozycji wyjściowej.',
                'tips' => 'Przez całe ćwiczenie utrzymuj klatkę piersiową przyklejoną do poduszki oporowej – unikaj odchylania tułowia do tyłu podczas przyciągania ciężaru. Skup się na pracy łopatek, a nie tylko na zginaniu rąk.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Kaptur', 'Biceps', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'seated_row',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie pionowe na maszynie (odpowiednik ławki poziomej)',
                'description' => 'Wielostawowe ćwiczenie klatki piersiowej wykonywane w pozycji siedzącej z pionowym oparciem oraz stałym, poziomym torem ruchu zbliżonym do wyciskania na ławce płaskiej. Ruch startuje z ugiętymi łokciami i dłońmi na poziomych uchwytach na wysokości klatki piersiowej, a kończy pełnym wypchnięciem ramion w przód z zachowaniem stabilnej pozycji tułowia.',
                'tips' => 'Trzymaj łopatki ściągnięte i dociśnięte do pionowego oparcia, aby pełne napięcie pozostało na klatce piersiowej zamiast przechodzić na przednie aktony barków.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa'],
                'image_prefix' => 'vertical_bench_press',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Ściąganie drążka wyciągu pionowego (Lat Pulldown)',
                'description' => 'Usiądź na siedzisku maszyny i zablokuj uda pod wałkami oporowymi. Chwyć rączki urządzenia szerokim chwytem. Kontrolowanym, dynamicznym ruchem przyciągnij ramiona maszyny w dół, kierując uchwyty w stronę górnej części klatki piersiowej i mocno ściągając łopatki. Następnie powolnym, płynnym ruchem pozwól ramionom powrócić do pozycji wyjściowej, w pełni rozciągając mięśnie grzbietu.',
                'tips' => 'Podczas ściągania ciężaru utrzymuj lekko odchyloną, ale stabilną sylwetkę i nie szarp tułowiem. Ruch powinien być zapoczątkowany przez opuszczenie łopatek, a nie tylko siłę ramion.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'vertical_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Biceps', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'lat_pulldown_machine',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie na ławce poziomej na maszynie (Supine Bench Press)',
                'description' => 'Połóż się płasko na ławce maszyny, opierając stopy stabilnie na podłodze. Chwyć rączki urządzenia na szerokość klatki piersiowej. Kontrolowanym, dynamicznym ruchem wypchnij ramiona maszyny w górę, prostując ręce, ale unikając blokowania łokci. Następnie powoli opuść ciężar do pozycji wyjściowej, aż poczujesz lekkie rozciąganie w klatce piersiowej.',
                'tips' => 'Przez cały czas trwania ćwiczenia dbaj o to, aby łopatki były ściągnięte, a pośladki i plecy mocno przylegały do ławki. Nie odrywaj stóp od podłoża.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna'],
                'image_prefix' => 'supine_bench_press_machine',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Skłony tułowia na ławce skośnej (Adjustable Ab Bench)',
                'description' => 'Usiądź na ławce skośnej, zaprzyj stopy pod dolnymi wałkami, a łydki pod górnymi wałkami oporowymi. Skrzyżuj ręce na klatce piersiowej lub trzymaj dłonie przy skroniach. Z pozycji leżącej wykonaj skłon, unosząc tułów w górę poprzez spięcie mięśni brzucha, aż klatka piersiowa zbliży się do kolan. Powoli i pod pełną kontrolą opuść tułów z powrotem do pozycji wyjściowej.',
                'tips' => 'Podczas wykonywania ruchu skup się na rolowaniu kręgosłupa (zaokrąglaniu pleców), a nie na unoszeniu całego, prostego tułowia z bioder. Unikaj ciągnięcia dłońmi za głowę/kark, aby zapobiec kontuzjom odcinka szyjnego.',
                'category' => 'Brzuch',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_BODYWEIGHT,
                'primary' => 'Prosty brzucha',
                'secondary' => ['Skośne brzucha'],
                'image_prefix' => 'adjustable_ab_bench',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Wyciskanie sztangi nad głowę na ławce pionowej (Shoulder Bench)',
                'description' => 'Usiądź na ławce, opierając plecy stabilnie o oparcie. Chwyć sztangę nachwytem, nieco szerzej niż szerokość barków, i zdejmij ją ze stojaków. Kontrolowanym ruchem opuść sztangę w pionowej linii, aż znajdzie się na wysokości obojczyków lub górnej części klatki piersiowej. Następnie dynamicznym, ale kontrolowanym ruchem wyciśnij sztangę w górę, prostując ramiona nad głową, pamiętając, aby nie blokować łokci.',
                'tips' => 'Przez cały czas trwania ruchu utrzymuj napięty brzuch i dbaj o to, aby odcinek lędźwiowy nie wyginał się nadmiernie w łuk. Stopy powinny mocno i płasko spoczywać na podłożu, zapewniając stabilną podstawę do wyciskania.',
                'category' => 'Barki',
                'mechanicType' => 'compound',
                'movementPattern' => 'overhead_press',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - przód',
                'secondary' => ['Triceps - głowa boczna', 'Górna część pleców', 'Kaptur'],
                'image_prefix' => 'shoulder_bench',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Krzyżowe wznosy ramion bokiem na wyciągu dolnym',
                'description' => 'Stań na środku bramy, trzymając stopy na szerokość barków. Chwyć lewą rączkę wyciągu dolnego prawą dłonią, a prawą rączkę lewą dłonią, krzyżując linki przed miednicą. Utrzymując delikatne ugięcie w łokciach, unoś ramiona na boki, aż znajdą się na wysokości barków, prowadząc ruch w płaszczyźnie poziomej. Powróć do pozycji startowej z pełną kontrolą obciążenia.',
                'tips' => 'Inicjuj i prowadź ruch łokciami, unikając szarpania ciężaru. Zachowaj stabilny, nieruchomy tułów i nie używaj nóg do wybijania obciążenia w górę.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'lateral_raises',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - bok',
                'secondary' => ['Górna część pleców', 'Kaptur'],
                'image_prefix' => 'cable_crossover_lateral_raise',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Krzyżowanie linek wyciągu górnego',
                'description' => 'Stań centralnie w bramie wyciągu, trzymając rączki górnych wyciągów. Wykonaj wykrok w przód dla stabilizacji i lekko pochyl tułów. Ramiona rozłóż szeroko, zachowując delikatne ugięcie w łokciach (faza początkowa). Z tej pozycji płynnym ruchem ściągnij linki wyciągu do wewnątrz, łącząc dłonie przed klatką piersiową (faza końcowa). Maksymalnie napnij mięśnie, a następnie pod pełną kontrolą powoli wróć do szerokiego rozstawienia ramion.',
                'tips' => 'Utrzymuj stały, niezmienny kąt ugięcia w stawach łokciowych przez cały zakres ruchu, aby wyizolować pracę klatki piersiowej. Ruch powinien przypominać obejmowanie szerokiego drzewa.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Barki - przód'],
                'image_prefix' => 'cable_crossover',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Wyciskanie sztangi nad głowę stojąc',
                'description' => 'Stań w stabilnym, lekkim rozkroku, trzymając sztangę nachwytem nieco szerzej niż szerokość barków. Oprzyj sztangę na wysokości obojczyków, trzymając łokcie skierowane lekko w przód (faza początkowa). Dynamicznym, kontrolowanym ruchem wyciśnij sztangę pionowo nad głowę aż do pełnego wyprostu ramion, delikatnie przesuwając głowę w przód pod sztangę (faza końcowa). Powoli opuść ciężar z powrotem na obojczyki.',
                'tips' => 'Mocno napnij mięśnie pośladkowe oraz prosty brzucha, aby zapobiec niebezpiecznemu wyginaniu odcinka lędźwiowego kręgosłupa w trakcie wyciskania.',
                'category' => 'Barki',
                'mechanicType' => 'compound',
                'movementPattern' => 'overhead_press',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - przód',
                'secondary' => ['Triceps - głowa boczna', 'Klatka piersiowa - góra', 'Kaptur'],
                'image_prefix' => 'barbell_overhead_press',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Martwy ciąg klasyczny',
                'description' => 'Stań w lekkim rozkroku, stopy na szerokość bioder, sztanga nad środkiem stóp. Wykonaj opad tułowia z jednoczesnym ugięciem kolan i chwyć gryf nachwytem nieco szerzej niż rozstaw kolan (faza początkowa). Utrzymując proste plecy i napięty brzuch, dynamicznie unieś ciężar, prostując biodra i kolana, aż do pełnego wyprostu sylwetki, prowadząc sztangę blisko ciała (faza końcowa). Kontrolowanym ruchem opuść sztangę na podłoże.',
                'tips' => 'Zacznij ruch od napięcia pośladków i brzucha, a sztangę prowadź jak najbliżej piszczeli i ud. Nie pozwalaj na zaokrąglenie pleców (tzw. „koci grzbiet”) pod obciążeniem.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'hinge',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Tył uda (Kulszowo-goleniowe)',
                'secondary' => ['Pośladki', 'Czworogłowy uda', 'Prostownik grzbietu', 'Kaptur', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'deadlift',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wiosłowanie sztangą w opadzie tułowia',
                'description' => 'Stań w rozkroku na szerokość barków, ugnij lekko kolana i pochyl prosty tułów do przodu (prawie równolegle do podłogi). Chwyć sztangę nachwytem nieco szerzej niż szerokość barków, ramiona swobodnie opuszczone w dół (faza początkowa). Dynamicznie przyciągnij sztangę do dolnej części brzucha, prowadząc łokcie blisko ciała i mocno ściągając łopatki (faza końcowa). Powoli i z pełną kontrolą opuść sztangę do pozycji wyjściowej.',
                'tips' => 'Przez cały czas trwania ćwiczenia utrzymuj naturalną krzywiznę kręgosłupa i napięte mięśnie brzucha. Nie szarp ciężaru tułowiem.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Biceps', 'Górna część pleców', 'Kaptur', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'barbell_row',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Uginanie ramion z hantlami na ławce skośnej',
                'description' => 'Usiądź na ławce skośnej z hantlami w dłoniach. Oprzyj plecy płasko na oparciu, a ramiona opuść luźno w dół prostopadle do podłogi. Unieś hantle poprzez zgięcie stawów łokciowych, utrzymując ramiona nieruchomo. Następnie powoli opuść ciężar do pozycji wyjściowej.',
                'tips' => 'Trzymaj łokcie blisko tułowia i pilnuj, aby nie przesuwały się do przodu podczas unoszenia hantli. Skup się na pełnym rozciągnięciu mięśnia w dolnej fazie ruchu.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'incline_dumbbell_curl',
                'incrementStep' => 1.0
            ],
            [
                'name' => 'Uginanie młotkowe (Hammer Curl)',
                'description' => 'Stań prosto, trzymając hantle wzdłuż tułowia nachwytem neutralnym (kciuki skierowane do góry). Uginaj ramiona w łokciach, unosząc hantle w kierunku barków bez zmiany ustawienia nadgarstków. Następnie powoli opuść ciężar do pozycji początkowej.',
                'tips' => 'Utrzymuj łokcie blisko tułowia i nieruchome barki. Nie kołysz tułowiem ani nie wykorzystuj rozpędu. Zachowaj neutralny chwyt przez cały ruch i kontroluj opuszczanie hantli.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'hammer_curl',
                'incrementStep' => 1.0
            ],
            [
                'name' => 'Uginanie ramienia w podporze (Concentration Curl)',
                'description' => 'Usiądź na ławce z nogami rozstawionymi na boki. Oprzyj łokieć ćwiczonego ramienia o wewnętrzną stronę uda. Trzymając hantel podchwytem, powoli uginaj ramię, unosząc ciężar w kierunku barku. Następnie kontrolowanym ruchem opuść hantel do pełnego wyprostu ramienia.',
                'tips' => 'Utrzymuj łokieć nieruchomo i stabilnie oparty o udo przez cały ruch. Nie odrywaj ramienia od podpory, nie kołysz tułowiem i unikaj szarpania ciężarem. Utrzymuj nadgarstek w jednej linii z przedramieniem.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_UNILATERAL,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'concentration_curl',
                'incrementStep' => 1.0
            ],
            [
                'name' => 'Wyciskanie hantla zza głowy oburącz siedząc',
                'description' => 'Ćwiczenie izolowane na mięsień trójgłowy ramienia wykonywane w pozycji siedzącej z hantlem trzymanym oburącz pod krążkiem. W fazie początkowej hantel opuszczany jest za głowę przy zgięciu w stawach łokciowych i silnym rozciągnięciu głowy długiej tricepsa, a w fazie końcowej następuje wyprost ramion w górę.',
                'tips' => 'Utrzymuj łokcie skierowane w miarę możliwości do przodu i w górę, unikając ich nadmiernego rozchodzenia się na boki oraz przeprostu odcinka lędźwiowego kręgosłupa.',
                'category' => 'Triceps',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa długa',
                'secondary' => ['Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa', 'Barki - przód'],
                'image_prefix' => 'wyciskanie_hantli_zza_glowy_oburacz_siedzac',
                'incrementStep' => 2.0
            ],
            [
                'name' => 'Uginanie nadgarstków ze sztangą podchwytem',
                'description' => 'Ćwiczenie izolowane na mięśnie zginacze przedramion. W pozycji siedzącej na ławce całe przedramiona spoczywają stabilnie na udach i kolanach, a dłonie trzymają sztangę podchwytem tuż za linią kolan. W fazie początkowej nadgarstki są maksymalnie wyprostowane w dół, natomiast w fazie końcowej następuje ich kontrolowane zgięcie ku górze wyłącznie pracą stawu nadgarstkowego.',
                'tips' => 'Przez cały czas trwania serii utrzymuj całe przedramiona i łokcie dociśnięte do ud, aby całkowicie wyeliminować pracę ramion i zmusić do pracy wyłącznie nadgarstki.',
                'category' => 'Przedramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Przedramiona - zginacze (przód)',
                'secondary' => [],
                'image_prefix' => 'barbell_wrist_curl_underhand',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Zawijanie linki na wyciągu dolnym',
                'description' => 'Ćwiczenie izolowane na mięśnie przedramion wykonywane w pozycji stojącej przodem do wyciągu dolnego. W fazie początkowej ramiona są wyprostowane przed sobą na wysokości klatki piersiowej, a dłonie trzymają wałek nachwytem przy rozwiniętej lince. W fazie końcowej następuje naprzemienne, kontrolowane nawijanie linki na wałek wyłącznie ruchem nadgarstków, unosząc ciężar stosu w górę.',
                'tips' => 'Utrzymuj ramiona nieruchomo na stałej wysokości przez całą serię i unikaj kołysania tułowiem – cały ruch nawijania musi wynikać wyłącznie z pracy nadgarstków.',
                'category' => 'Przedramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Przedramiona - prostowniki (tył)',
                'secondary' => ['Przedramiona - zginacze (przód)', 'Barki - przód'],
                'image_prefix' => 'low_cable_wrist_roller',
                'incrementStep' => 5.0
            ],

            // --- NOWE (Z UZUPEŁNIONYM movementPattern I loadType) ---
            [
                'name' => 'Wyciskanie hantli na ławce skośnej dodatniej',
                'description' => 'Wielostawowe ćwiczenie siłowe ukierunkowane na górną część klatki piersiowej, wykonywane na ławce ustawionej pod kątem dodatnim (30–45°). Ruch polega na kontrolowanym opuszczeniu hantli na wysokość górnej części klatki piersiowej z łokciami prowadzonymi pod kątem ok. 45° względem tułowia, a następnie dynamicznym wyciśnięciu ciężaru pionowo w górę do pełnego wyprostu ramion.',
                'tips' => 'Utrzymuj ściągnięte i opuszczone łopatki przez cały czas trwania serii, a przedramiona prowadź prostopadle do podłoża, aby odciążyć stawy barkowe.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Klatka piersiowa - góra',
                'secondary' => ['Barki - przód', 'Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa'],
                'image_prefix' => 'wyciskanie_hantli_na_lawce_skosnej_dodatniej',
                'incrementStep' => 2.0
            ],
            [
                'name' => 'Wznosy ramienia bokiem na wyciągu dolnym (Cable Lateral Raise)',
                'description' => 'Izolowane ćwiczenie ukierunkowane na boczny akton mięśnia naramiennego, zapewniające stałe napięcie mięśniowe w całym zakresie ruchu. Ruch rozpoczyna się z pozycji stojącej bokiem do wyciągu dolnego z ręką opuszczoną przed biodrem i napiętą linką, a kończy płynnym odwiedzeniem lekko ugiętego ramienia w bok do wysokości barku.',
                'tips' => 'Prowadź ruch łokciem, a nie dłonią, i utrzymuj stabilny tułów bez kołysania, aby uniknąć przejmowania pracy przez mięśnie czworoboczne.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'lateral_raises',
                'loadType' => Machine::LOAD_UNILATERAL,
                'primary' => 'Barki - bok',
                'secondary' => ['Kaptur', 'Barki - przód'],
                'image_prefix' => 'cable_lateral_raise',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Face Pull (Przyciąganie liny do twarzy)',
                'description' => 'Wielostawowe ćwiczenie na wyciągu ukierunkowane na tylny akton mięśni naramiennych, mięśnie górnej części pleców oraz rotatory zewnętrzne barku. Ruch rozpoczyna się od pozycji stojącej przodem do wyciągu z ramionami wyprostowanymi w przód i napiętą liną na wysokości twarzy, a kończy przyciągnięciem uchwytu w kierunku czoła z jednoczesnym rozciągnięciem końców liny na boki i rotacją zewnętrzną ramion.',
                'tips' => 'Prowadź łokcie wysoko na linii barków i w końcowej fazie ruchu kieruj kciuki w tył, aby zmaksymalizować rotację zewnętrzną i pracę tylnego aktonu barku.',
                'category' => 'Barki',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - tył',
                'secondary' => ['Górna część pleców', 'Kaptur', 'Barki - bok'],
                'image_prefix' => 'face_pull',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Rumuński martwy ciąg ze sztangą (RDL)',
                'description' => 'Wielostawowe ćwiczenie oparte na wzorcu zawiasu biodrowego (hip hinge), silnie angażujące tylną taśmę mięśniową. Ruch rozpoczyna się z pozycji wyprostowanej ze sztangą trzymaną nachwytem przed udami, a następnie polega na kontrolowanym wypychaniu bioder w tył przy zachowaniu prostych pleców i lekko ugiętych kolan aż do opuszczenia gryfu na wysokość połowy piszczeli, po czym następuje dynamiczny powrót do wyprostu przez spięcie pośladków.',
                'tips' => 'Prowadź sztangę jak najbliżej ud i piszczeli przez cały czas trwania ruchu oraz utrzymuj neutralny kręgosłup, kończąc opuszczanie w momencie, gdy biodra przestają cofać się w tył.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'hinge',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Tył uda (Kulszowo-goleniowe)',
                'secondary' => ['Pośladki', 'Prostownik grzbietu', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'rumunski_martwy_ciag_rdl',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wspięcia na palcach na maszynie Smitha',
                'description' => 'Izolowane ćwiczenie angażujące mięśnie łydek poprzez dynamiczne zgięcie podeszwowe stawów skokowych przy wyprostowanych kolanach i ustabilizowanej sylwetce. Sztanga suwnicy Smitha spoczywa na górnej części mięśni czworobocznych, umożliwiając kontrolowany ruch wspięcia na samych palcach z pełnym napięciem w szczytowej fazie oraz powolnym opuszczaniem pięt do pozycji wyjściowej.',
                'tips' => 'Utrzymuj wyprostowane kolana przez cały czas trwania ruchu i zatrzymaj wspięcie na sekundę w najwyższym punkcie, aby zmaksymalizować napięcie mięśnia brzuchatego łydki.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Łydki',
                'secondary' => [],
                'image_prefix' => 'smith_machine_standing_calf_raise',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wznosy hantli bokiem',
                'description' => 'Ćwiczenie izolowane, w którym ruch odbywa się głównie w stawie ramiennym. Początkowa faza to pozycja stojąca lub siedząca z hantlami przy udach. Faza końcowa to uniesienie wyprostowanych lub lekko ugiętych ramion bokiem do poziomu barków, gdzie następuje maksymalne napięcie mięśni naramiennych.',
                'tips' => 'Unikaj zarzucania tułowiem i używania zbyt dużego ciężaru; skup się na kontrolowanym ruchu i prowadzeniu łokciami, a nie dłońmi.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'lateral_raises',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Barki - bok',
                'secondary' => ['Barki - przód', 'Górna część pleców'],
                'image_prefix' => 'lateral_dumbbell_raise',
                'incrementStep' => 1.0
            ],
            [
                'name' => 'Naprzemienne wznosy hantli przód chwytem młotkowym',
                'description' => 'Ćwiczenie izolowane ukierunkowane na przedni akton mięśni naramiennych. Ruch rozpoczyna się z pozycji stojącej z ramionami opuszczonymi wzdłuż tułowia i hantlami trzymanymi chwytem neutralnym (młotkowym), po czym następuje naprzemienne zgięcie w stawie ramiennym i uniesienie jednego ramienia w przód do wysokości barków przy zachowaniu stabilnego tułowia.',
                'tips' => 'Utrzymuj lekko ugięte łokcie i napięty brzuch, aby uniknąć bujania tułowiem oraz przejmowania pracy przez odcinek lędźwiowy kręgosłupa.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Barki - przód',
                'secondary' => ['Barki - bok', 'Klatka piersiowa - góra', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'alternating_dumbbell_hammer_front_raise',
                'incrementStep' => 1.0
            ],
            [
                'name' => 'Uginanie przedramion ze sztangą',
                'description' => 'Podstawowe ćwiczenie izolowane rozwijające mięśnie dwugłowe ramienia. Ruch rozpoczyna się z pozycji stojącej z ramionami wyprostowanymi wzdłuż tułowia i sztangą trzymaną podchwytem na szerokość barków, po czym następuje koncentryczne zgięcie w stawach łokciowych i uniesienie gryfu do wysokości górnej części klatki piersiowej przy nieruchomych łokciach.',
                'tips' => 'Utrzymuj łokcie stabilnie przy tułowiu przez cały zakres ruchu i nie kołysz ciałem, aby zmaksymalizować napięcie mięśni dwugłowych ramienia.',
                'category' => 'Biceps',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)', 'Barki - przód'],
                'image_prefix' => 'barbell_biceps_curl',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wiosłowanie szerokim chwytem na wyciągu dolnym',
                'description' => 'Wielostawowe ćwiczenie na wyciągu dolnym angażujące mięśnie grzbietu i tylne aktony barków. Ruch rozpoczyna się w pozycji siedzącej z nogami opartymi o platformy, stabilnym tułowiem i ramionami wyprostowanymi w przód trzymającymi szeroki drążek, po czym następuje ściągnięcie drążka w kierunku dolnej klatki piersiowej z retrakcją łopatek.',
                'tips' => 'Utrzymuj stabilny tułów bez nadmiernego pochylania w przód i w tył oraz skup się na ściągnięciu łopatek w końcowej fazie ruchu.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Górna część pleców',
                'secondary' => ['Najszerszy grzbietu', 'Barki - tył', 'Biceps'],
                'image_prefix' => 'wide_grip_seated_low_cable_row',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Odwodzenie nóg na maszynie siedząc',
                'description' => 'Ćwiczenie izolowane na maszynie ze stosem angażujące mięśnie odwodzące staw biodrowy. Ruch rozpoczyna się w pozycji siedzącej z plecami opartymi o oparcie i udami złączonymi przy wewnętrznych poduszkach, po czym następuje odwiedzenie obu nóg na zewnątrz z pokonaniem oporu stosu przy zachowaniu stabilnego tułowia.',
                'tips' => 'Utrzymuj plecy przylegające do oparcia i kontroluj fazę powrotu, nie pozwalając na gwałtowne złączenie ud.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Odwodziciele',
                'secondary' => ['Pośladki'],
                'image_prefix' => 'seated_hip_abduction_machine',
                'incrementStep' => 5.0
            ],
            [
                'name' => 'Przenoszenie sztangi za głowę leżąc',
                'description' => 'Ćwiczenie angażujące mięśnie najszersze grzbietu, grupę klatki piersiowej (szczególnie dół i środek) oraz tricepsy, polegające na przenoszeniu sztangi po łuku zza głowy nad klatkę piersiową w pozycji leżącej na ławce poziomej.',
                'tips' => 'Utrzymuj stały, lekko ugięty kąt w łokciach przez cały ruch, aby izolować pracę mięśni grzbietu i klatki piersiowej i nie obciążać nadmiernie stawów łokciowych.',
                'category' => 'Plecy',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Klatka piersiowa - dół', 'Klatka piersiowa - środek', 'Triceps - głowa długa'],
                'image_prefix' => 'przenoszenie_sztangi_za_glowe_lezac',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Szrugsy ze sztangą',
                'description' => 'Ćwiczenie izolowane angażujące przede wszystkim górną część mięśnia czworobocznego grzbietu poprzez pionowe unoszenie barków ze sztangą trzymaną z przodu na wyprostowanych ramionach.',
                'tips' => 'Unoś barki pionowo w stronę uszu na prostych ramionach i unikaj krążenia barkami ani uginania łokci podczas wznosu.',
                'category' => 'Plecy',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Kaptur',
                'secondary' => ['Górna część pleców', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'szrugsy_ze_sztanga',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Podciąganie sztangi do brody',
                'description' => 'Wielostawowe ćwiczenie angażujące mięśnie naramienne oraz górną część mięśnia czworobocznego grzbietu poprzez pionowe podciąganie sztangi wzdłuż tułowia z pozycji zwisu przed udami w kierunku wysokości klatki piersiowej i brody przy jednoczesnym odwodzeniu ramion i zginaniu łokci.',
                'tips' => 'Prowadź łokcie wysoko i na zewnątrz względem dłoni, utrzymując tułów prosto i unikając szarpania obciążenia.',
                'category' => 'Barki',
                'mechanicType' => 'compound',
                'movementPattern' => 'overhead_press',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Barki - bok',
                'secondary' => ['Barki - przód', 'Barki - tył', 'Kaptur', 'Górna część pleców', 'Biceps'],
                'image_prefix' => 'podciaganie_sztangi_do_brody',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Przysiad ze sztangą',
                'description' => 'Podstawowe ćwiczenie wielostawowe angażujące mięśnie czworogłowe uda oraz pośladki poprzez jednoczesne zgięcie w stawach biodrowych, kolanowych i skokowych ze sztangą spoczywającą na górnej części pleców, a następnie wyprost do pozycji wyjściowej.',
                'tips' => 'Utrzymuj neutralny kręgosłup, napięty brzuch i ciężar równomiernie rozłożony na całych stopach, prowadząc kolana w linii stóp bez ich zapadania do środka.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Przywodziciele', 'Prostownik grzbietu', 'Prosty brzucha'],
                'image_prefix' => 'przysiad_ze_sztanga',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Uginanie przedramion ze sztangą łamaną',
                'description' => 'To ćwiczenie izolacyjne angażuje głównie mięśnie dwugłowe ramion (bicepsy) oraz ramienno-promieniowe. Ruch polega na zginaniu przedramion w stawach łokciowych, trzymając sztangę łamaną (EZ-bar) podchwytem, przy zachowaniu stabilnej pozycji ciała.',
                'tips' => 'Utrzymuj łokcie blisko tułowia i unikaj bujania ciałem, aby maksymalnie zaangażować bicepsy. Unoszenie sztangi do pełnego spięcia, a następnie kontrolowane opuszczanie.',
                'category' => 'Biceps',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Biceps',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'uginanie_przedramion_ze_sztanga_lamana',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie francuskie sztangi leżąc',
                'description' => 'Ćwiczenie izolowane angażujące mięśnie trójgłowe ramion, polegające na zginaniu i prostowaniu przedramion w stawach łokciowych ze sztangą w pozycji leżącej na ławce poziomej przy stabilnym ułożeniu ramion.',
                'tips' => 'Utrzymuj ramiona w miarę stabilnie i nie rozjeżdżaj łokci szeroko na boki, aby skupić pracę na mięśniach trójgłowych ramion i chronić stawy łokciowe.',
                'category' => 'Triceps',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa długa',
                'secondary' => ['Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa'],
                'image_prefix' => 'wyciskanie_francuskie_sztangi_lezac',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wyciskanie francuskie ze sztangą łamaną siedząc',
                'description' => 'Ćwiczenie izolowane angażujące przede wszystkim głowę długą mięśnia trójgłowego ramienia poprzez zginanie i prostowanie przedramion w stawach łokciowych ze sztangą łamaną trzymaną nad głową w pozycji siedzącej.',
                'tips' => 'Utrzymuj łokcie blisko głowy i nie rozsuwaj ich na boki podczas opuszczania sztangi łamanej za kark, aby maksymalnie rozciągnąć głowę długą tricepsa i chronić stawy łokciowe.',
                'category' => 'Triceps',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa długa',
                'secondary' => ['Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa', 'Przedramiona - prostowniki (tył)'],
                'image_prefix' => 'wyciskanie_francuskie_ze_sztanga_lamana_siedzac',
                'incrementStep' => 2.5
            ],
            [
                'name' => 'Wypychanie bioder na maszynie ze stosem (Hip Thrust Machine)',
                'description' => 'Ustaw stopy pewnie na platformie z napiętym korpusem i neutralnym kręgosłupem, opierając górną część pleców o podparcie oraz dłonie na uchwytach, a wałek biodrowy w dolnej części bioder/miednicy. Rozpocznij w pozycji wyjściowej z biodrami opuszczonymi i ugiętymi kolanami, a następnie wypchnij biodra w górę poprzez mocne zaparcie się stopami o platformę aż do pełnego wyprostu bioder i napięcia pośladków z tułowiem w jednej linii (bez nadmiernego przeprostu w odcinku lędźwiowym), po czym kontroluj powrót do pozycji początkowej.',
                'tips' => 'Utrzymuj napięty korpus, neutralny odcinek lędźwiowy oraz pełne stopy na platformie przez cały ruch, koncentrując się na mocnym dopięciu pośladków w górnej fazie bez wypychania żebrami w górę.',
                'category' => 'Pośladki',
                'mechanicType' => 'compound',
                'movementPattern' => 'hinge',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Pośladki',
                'secondary' => ['Tył uda (Kulszowo-goleniowe)', 'Czworogłowy uda', 'Prostownik grzbietu', 'Prosty brzucha'],
                'image_prefix' => 'hip_thrust_machine',
                'incrementStep' => 5.0,
            ],
            [
                'name' => 'Wykroki z hantlami (Dumbbell Lunges)',
                'description' => 'Stań prosto z hantlami trzymanymi chwytem neutralnym wzdłuż tułowia, napiętym korpusem oraz neutralnym kręgosłupem. Rozpocznij w pozycji wyjściowej ze stabilnym ustawieniem stóp i wyprostowanymi ramionami po bokach ciała, a następnie wykonaj krok do przodu (lub zejdź w dół w wykroku) z ugięciem obu kolan i kontrolą opuszczania tylnego kolana w stronę podłogi, utrzymując przednie kolano prowadzone stabilnie nad stopą i tułów napięty bez zapadania się w odcinku lędźwiowym, po czym wypchnij się mocnym odepchnięciem z przedniej stopy z powrotem do pozycji wyjściowej.',
                'tips' => 'Utrzymuj stabilny, napięty korpus, neutralny kręgosłup oraz prowadzenie przedniego kolana w linii stopy przez cały zakres ruchu, unikając pochylania tułowia w przód i uciekania kolana do wewnątrz.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Łydki', 'Przywodziciele', 'Prosty brzucha'],
                'image_prefix' => 'dumbbell_lunges',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Allahy / przyciąganie linki wyciągu górnego w skosie (Kneeling Cable Crunch)',
                'description' => 'Uklęknij przed wyciągiem górnym z ustabilizowanymi biodrami, napiętym korpusem i dłońmi trzymającymi końce sznura w okolicy czoła lub górnej części klatki piersiowej. Rozpocznij w pozycji wyjściowej z wyprostowanym tułowiem i stałym kątem ramion względem klatki piersiowej, a następnie wykonaj kontrolowane zgięcie kręgosłupa w dół i lekko w skosie z mocnym spięciem mięśni brzucha bez zaciągania ciężaru samymi rękami ani cofania bioder w tył, po czym płynnie wróć do pozycji początkowej.',
                'tips' => 'Utrzymuj stały kąt ramion względem tułowia oraz nieruchome biodra przez cały ruch, inicjując zgięcie z mięśni brzucha i kontrolując powrót w fazie rozciągania.',
                'category' => 'Brzuch',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Prosty brzucha',
                'secondary' => ['Skośne brzucha'],
                'image_prefix' => 'kneeling_cable_crunch',
                'incrementStep' => 5.0,
            ],
            [
                'name' => 'Ściąganie drążka wyciągu górnego wąskim chwytem neutralnym (Close-Grip Neutral Lat Pulldown)',
                'description' => 'Usiądź na wyciągu górnym z udami zablokowanymi pod wałkami, stopami stabilnie na podłodze, napiętym korpusem i neutralnym kręgosłupem, chwytając drążek/uchwyt wąskim chwytem neutralnym (dłonie zwrócone do siebie). Rozpocznij w pozycji wyjściowej z ramionami wyprostowanymi w górze i pełnym rozciągnięciem mięśni najszerszych grzbietu, a następnie ściągnij uchwyt w stronę górnej części klatki piersiowej poprzez obniżenie i ściągnięcie łopatek oraz prowadzenie łokci blisko wzdłuż tułowia aż do pełnego skurczu mięśni grzbietu bez kołysania tułowiem, po czym kontroluj powrót ciężaru w górę.',
                'tips' => 'Prowadź łokcie blisko tułowia i inicjuj ruch obniżeniem oraz ściągnięciem łopatek, utrzymując napięty korpus i unikając szarpania ciężarem lub nadmiernego odchylania pleców w tył.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'vertical_pull',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Biceps', 'Barki - tył', 'Kaptur', 'Przedramiona - zginacze (przód)', 'Triceps - głowa długa', 'Prosty brzucha'],
                'image_prefix' => 'close_grip_neutral_lat_pulldown',
                'incrementStep' => 5.0,
            ],
            [
                'name' => 'Wyprosty tułowia na ławce rzymskiej (Back Extension)',
                'description' => 'Ustaw biodra tuż przed krawędzią podparcia ławki rzymskiej tak, aby miednica mogła swobodnie pracować w zawiasie biodrowym, zablokuj stopy i kostki, napnij korpus oraz utrzymaj neutralny kręgosłup i dłonie skrzyżowane na klatce piersiowej lub przy głowie. Rozpocznij w kontrolowanym pochyleniu tułowia w dół z zachowaniem neutralnych pleców, a następnie wyprostuj biodra w górę do równej linii tułowia, bioder i nóg z mocnym napięciem mięśni pośladkowych i prostowników grzbietu bez przeprostu w odcinku lędźwiowym, po czym powoli wróć do pozycji wyjściowej.',
                'tips' => 'Zatrzymaj ruch w linii neutralnego kręgosłupa i nie wyginaj nadmiernie odcinka lędźwiowego w tył w górnej fazie, kontrolując opuszczanie ciężaru tułowia.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'hinge',
                'loadType' => Machine::LOAD_BODYWEIGHT,
                'primary' => 'Prostownik grzbietu',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Prosty brzucha', 'Skośne brzucha'],
                'image_prefix' => 'back_extension',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Wspięcia na palce siedząc na maszynie (Seated Calf Raise)',
                'description' => 'Usiądź na maszynie ze stopami opartymi na podwyższeniu (jedynie śródstopiem i palcami), zablokuj uda pod wałkami oporowymi tuż nad kolanami, utrzymuj wyprostowany tułów i chwyć uchwyty zabezpieczające. Rozpocznij od maksymalnego opuszczenia pięt poniżej poziomu platformy w celu pełnego rozciągnięcia mięśni łydek, a następnie wykonaj wspięcie na palce poprzez uniesienie pięt i kolan z obciążeniem aż do pełnego skurczu łydek, po czym powoli i kontrolowanie opuść pięty do pozycji wyjściowej.',
                'tips' => 'Wykonuj ruch w pełnym zakresie, opuszczając pięty głęboko w dół i unosząc je maksymalnie w górę z krótką pauzą w pełnym skurczu, unikając szarpania i odbijania ciężaru.',
                'category' => 'Łydki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Łydki',
                'secondary' => ['Przedramiona - zginacze (przód)'],
                'image_prefix' => 'seated_calf_raise',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Uginanie nóg siedząc na maszynie (Seated Leg Curl)',
                'description' => 'Usiądź na maszynie z plecami opartymi o oparcie, napiętym korpusem i neutralnym kręgosłupem, zablokuj uda pod wałkiem dociskowym tuż nad kolanami, chwyć boczne uchwyty i oprzyj tylną część podudzi/kostek o wałek ruchomy. Rozpocznij w pozycji wyjściowej z wyprostowanymi w przód nogami i pełnym rozciągnięciem mięśni tylnej grupy uda, a następnie ugnij kolana, ściągając wałek w dół i pod siedzisko aż do pełnego skurczu mięśni dwugłowych uda bez odrywania bioder od siedziska, po czym kontroluj powrót do pozycji początkowej.',
                'tips' => 'Dociskaj stabilnie uda pod wałkiem i utrzymuj biodra przyklejone do siedziska przez cały ruch, kontrolując powrót ciężaru w fazie rozciągania bez szarpania.',
                'category' => 'Nogi',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Tył uda (Kulszowo-goleniowe)',
                'secondary' => ['Łydki', 'Pośladki', 'Prosty brzucha'],
                'image_prefix' => 'seated_leg_curl',
                'incrementStep' => 5.0,
            ],
            [
                'name' => 'Prostowanie ramion nad głową z liną na wyciągu (Overhead Cable Tricep Extension)',
                'description' => 'Stań z napiętym korpusem i neutralnym kręgosłupem, trzymając końce liny wyciągu. Rozpocznij ze zgiętymi łokciami i rozciągniętą głową długą tricepsa, a następnie wyprostuj ramiona w górę do pełnego napięcia bez przeprostu lędźwiowego, po czym kontrolowanie wróć do pozycji wyjściowej.',
                'tips' => 'Utrzymuj żebra schowane i stabilne barki, unikając rozchodzenia łokci na boki.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa długa',
                'secondary' => ['Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa', 'Prosty brzucha'],
                'image_prefix' => 'overhead_cable_tricep_extension',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Wyciskanie hantli na ławce poziomej (Flat Dumbbell Bench Press)',
                'description' => 'Połóż się na ławce poziomej z ściągniętymi łopatkami, napiętym korpusem, naturalnym łukiem piersiowym i stopami pewnie opartymi o podłoże, trzymając parę hantli nad klatką piersiową. Rozpocznij od kontrolowanego opuszczenia hantli do poziomu klatki piersiowej z łokciami ugiętymi pod kątem około 45–75° względem tułowia i pionowymi przedramionami, a następnie wypchnij ciężar w górę i lekko do wewnątrz aż do pełnego napięcia klatki piersiowej bez zderzania hantli, po czym płynnie wróć do pozycji wyjściowej.',
                'tips' => 'Utrzymuj ściągnięte łopatki, stabilne nadgarstki oraz kontrolowany kąt łokci względem tułowia przez cały ruch, unikając rozchodzenia łokci na boki i odrywania pośladków od ławki.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_push',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Klatka piersiowa - góra', 'Klatka piersiowa - dół', 'Barki - przód', 'Triceps - głowa boczna', 'Triceps - głowa przyśrodkowa', 'Prosty brzucha'],
                'image_prefix' => 'flat_dumbbell_bench_press',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Rozpiętki z hantlami na ławce płaskiej (Flat Dumbbell Flyes)',
                'description' => 'Połóż się na ławce płaskiej z ściągniętymi łopatkami, napiętym korpusem i stopami pewnie opartymi o podłoże, trzymając parę hantli nad klatką piersiową z lekkim, stałym ugięciem łokci. Rozpocznij w pozycji górnej z ramionami uniesionymi nad klatką piersiową, a następnie opuść hantle szerokim łukiem na boki do poziomu klatki piersiowej w kontrolowanym rozciągnięciu mięśni piersiowych, po czym ściągnij je z powrotem w górę bez prostowania łokci na sztywno.',
                'tips' => 'Utrzymuj stały, lekko ugięty kąt w łokciach oraz ściągnięte łopatki przez cały ruch, nie schodząc hantlami poniżej bezpiecznej linii barków.',
                'category' => 'Klatka piersiowa',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Klatka piersiowa - środek',
                'secondary' => ['Klatka piersiowa - góra', 'Klatka piersiowa - dół', 'Barki - przód', 'Prosty brzucha'],
                'image_prefix' => 'flat_dumbbell_flyes',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Podciąganie na drążku (nachwyt / neutral) (Pull-Up)',
                'description' => 'Chwyć drążek nachwytem lub chwytem neutralnym na szerokość nieco większą niż barki, napnij korpus i utrzymuj neutralny kręgosłup. Rozpocznij w zwisie z ramionami wyprostowanymi i rozciągniętymi mięśniami najszerszymi grzbietu, a następnie podciągnij ciało w górę poprzez obniżenie i ściągnięcie łopatek oraz prowadzenie łokci w dół aż do uniesienia brody ponad drążek, po czym kontroluj powrót do zwisu.',
                'tips' => 'Inicjuj ruch pracą łopatek i utrzymuj napięty korpus bez bujania tułowiem oraz nadmiernego zadzierania głowy w górnej fazie.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'vertical_pull',
                'loadType' => Machine::LOAD_BODYWEIGHT,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Biceps', 'Barki - tył', 'Kaptur', 'Przedramiona - zginacze (przód)', 'Prosty brzucha'],
                'image_prefix' => 'pull_up_overhand_neutral',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Wiosłowanie hantlem w oparciu o ławkę (One-Arm Dumbbell Row)',
                'description' => 'Oprzyj jedno kolano i dłoń na ławce płaskiej, utrzymując napięty korpus, neutralny kręgosłup oraz drugą stopę stabilnie na podłożu, a w wolnej ręce chwyć hantla. Rozpocznij w pozycji rozciągnięcia z ramieniem swobodnie opuszczonym w dół, a następnie przyciągnij hantla w górę i lekko w stronę biodra poprzez ściągnięcie łopatki i prowadzenie łokcia blisko tułowia aż do pełnego skurczu mięśni grzbietu bez rotacji tułowia, po czym kontroluj powrót do pozycji początkowej.',
                'tips' => 'Utrzymuj neutralny kręgosłup oraz stabilne biodra i barki bez szarpania ciężarem, prowadząc ruch łokciem wzdłuż tułowia.',
                'category' => 'Plecy',
                'mechanicType' => 'compound',
                'movementPattern' => 'horizontal_pull',
                'loadType' => Machine::LOAD_UNILATERAL,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Górna część pleców', 'Barki - tył', 'Biceps', 'Kaptur', 'Przedramiona - zginacze (przód)', 'Skośne brzucha'],
                'image_prefix' => 'one_arm_dumbbell_row',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Odwrotne rozpiętki z hantlami (Dumbbell Reverse Fly)',
                'description' => 'Stań w stabilnym opadzie tułowia z biodrami cofniętymi w tył, lekko ugiętymi kolanami, napiętym korpusem i neutralnym kręgosłupem, trzymając parę hantli w wyciągniętych ku dołowi ramionach z dłońmi skierowanymi do siebie. Rozpocznij w pozycji wyjściowej z hantlami zwisającymi pod klatką piersiową przy lekko ugiętych łokciach, a następnie unieś ramiona szerokim łukiem na boki do wysokości barków poprzez odwiedzenie horyzontalne i skurcz tylnych aktonów mięśni naramiennych oraz górnej części pleców, po czym powoli i kontrolowanie opuść hantle do pozycji początkowej.',
                'tips' => 'Prowadź ruch wyłącznie pracą tylnej części barków bez szarpania tułowiem, utrzymując stałe, lekkie ugięcie w łokciach i unikając unoszenia barków ku uszom.',
                'category' => 'Barki',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Barki - tył',
                'secondary' => ['Górna część pleców', 'Kaptur', 'Prostownik grzbietu', 'Przedramiona - prostowniki (tył)'],
                'image_prefix' => 'dumbbell_reverse_fly',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Przysiad bułgarski z hantlami (Dumbbell Bulgarian Split Squat)',
                'description' => 'Ustaw się w wykroku tyłem do ławki z grzbietem jednej stopy opartym na podwyższeniu, przednią stopą stabilnie na podłożu, napiętym korpusem i neutralnym kręgosłupem, trzymając parę hantli wzdłuż tułowia. Rozpocznij w pozycji wyjściowej z biodrami wyprostowanymi, a następnie obniż miednicę pionowo lub lekko w tył do pełnego rozciągnięcia mięśni pośladkowych i czworogłowych uda (z zachowaniem stabilnego toru kolana przedniej nogi), po czym wypchnij się w górę poprzez mocne zaparcie się przednią stopą.',
                'tips' => 'Utrzymuj stabilny tułów i prowadź kolano przedniej nogi w linii stopy, unikając przeprostu w odcinku lędźwiowym na dole ruchu.',
                'category' => 'Nogi',
                'mechanicType' => 'compound',
                'movementPattern' => 'squat',
                'loadType' => Machine::LOAD_DUMBBELL_PAIR,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Przywodziciele', 'Prosty brzucha', 'Przedramiona - zginacze (przód)'],
                'image_prefix' => 'dumbbell_bulgarian_split_squat',
                'incrementStep' => 2.0,
            ],
            [
                'name' => 'Hip thrust ze sztangą (Barbell Hip Thrust)',
                'description' => 'Oprzyj górną część pleców i łopatki stabilnie o długi bok ławki płaskiej, ustaw stopy na podłożu na szerokość zbliżoną do barków, napnij korpus oraz ułóż sztangę z osłoną w zgięciu biodrowym. Rozpocznij w pozycji dolnej z opuszczonymi biodrami i rozciągniętymi mięśniami pośladkowymi, a następnie wypchnij biodra w górę poprzez mocne zaparcie się stopami aż do pełnego wyprostu bioder i dopięcia pośladków z tułowiem w jednej linii (z goleniami zbliżonymi do pionu i bez przeprostu lędźwiowego), po czym kontroluj powrót do pozycji początkowej.',
                'tips' => 'Utrzymuj lekko podwinięty podbródek, napięty korpus i neutralny odcinek lędźwiowy przez cały ruch, dopinając pośladki w górze bez wypychania żeber w stronę sufitu.',
                'category' => 'Pośladki',
                'mechanicType' => 'compound',
                'movementPattern' => 'hinge',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Pośladki',
                'secondary' => ['Tył uda (Kulszowo-goleniowe)', 'Czworogłowy uda', 'Prostownik grzbietu', 'Prosty brzucha'],
                'image_prefix' => 'barbell_hip_thrust',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Prostowanie ramion na wyciągu (drążek V) (Cable V-Bar Tricep Pushdown)',
                'description' => 'Stań przodem do wyciągu górnego ze stopami na szerokość barków, lekkim pochyleniem tułowia w przód, napiętym korpusem i neutralnym kręgosłupem, chwytając drążek V z łokciami utrzymywanymi blisko boków tułowia. Rozpocznij w pozycji wyjściowej ze zgiętymi łokciami (ok. 90°) i drążkiem na wysokości klatki piersiowej, a następnie wyprostuj ramiona w dół poprzez pełne napięcie mięśni trójgłowych ramion bez odrywania łokci od tułowia ani kołysania ciałem, po czym kontroluj powrót do pozycji początkowej.',
                'tips' => 'Utrzymuj stałe, nieruchome łokcie przy tułowiu oraz neutralne nadgarstki przez cały ruch, unikając wypychania barków w przód i przeprostu w odcinku lędźwiowym.',
                'category' => 'Ramiona',
                'mechanicType' => 'isolation',
                'movementPattern' => 'isolation',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Triceps - głowa boczna',
                'secondary' => ['Triceps - głowa przyśrodkowa', 'Triceps - głowa długa', 'Przedramiona - prostowniki (tył)', 'Prosty brzucha'],
                'image_prefix' => 'cable_v_bar_tricep_pushdown',
                'incrementStep' => 2.5,
            ],
            [
                'name' => 'Unoszenie nóg w zwisie / na poręczach (Captain\'s Chair Leg Raise)',
                'description' => 'Oprzyj przedramiona na poduszkach poręczy, plecy stabilnie na oparciu i napnij korpus z neutralnym kręgosłupem, utrzymując nogi swobodnie opuszczone w pozycji wyjściowej. Unieś kolana lub wyprostowane nogi w górę poprzez zgięcie bioder oraz kontrolowane podwinięcie miednicy aż do pełnego napięcia mięśni brzucha, po czym powoli opuść kończyny do zwisu bez bujania tułowiem.',
                'tips' => 'Inicjuj ruch lekkim podwinięciem miednicy i utrzymuj stabilne barki oparte o poręcze, unikając rozkołysania ciała oraz odrywania pleców od oparcia.',
                'category' => 'Brzuch',
                'mechanicType' => 'isolation',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_BODYWEIGHT,
                'primary' => 'Prosty brzucha',
                'secondary' => ['Skośne brzucha', 'Przywodziciele', 'Czworogłowy uda'],
                'image_prefix' => 'captains_chair_leg_raise',
                'incrementStep' => 2.5,
            ],

            // --- MASZYNY CARDIO ---
            [
                'name' => 'Bieżnia Elektryczna',
                'description' => 'Trening biegowy na bieżni elektrycznej. Świetny sposób na poprawę wydolności tlenowej i spalanie kalorii. Utrzymuj wyprostowaną sylwetkę i patrz przed siebie.',
                'tips' => 'Zacznij od kilkuminutowego marszu, by rozgrzać stawy. Jeśli czujesz zmęczenie, zmniejsz prędkość lub zwiększ kąt nachylenia zamiast trzymać się poręczy.',
                'category' => 'Cardio',
                'mechanicType' => 'cardio',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Łydki',
                'secondary' => ['Czworogłowy uda', 'Tył uda (Kulszowo-goleniowe)', 'Pośladki'],
                'image_prefix' => 'treadmill'
            ],
            [
                'name' => 'Rowerek Stacjonarny',
                'description' => 'Trening wydolnościowy na rowerze stacjonarnym. Niskie obciążenie dla stawów kolanowych. Dostosuj wysokość siodełka tak, aby przy maksymalnym wyproście noga była lekko ugięta w kolanie.',
                'tips' => 'Staraj się pedałować okrężnie, "ciągnąc" pedały w górę (jeśli masz noski lub system SPD), a nie tylko wciskając je w dół.',
                'category' => 'Cardio',
                'mechanicType' => 'cardio',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Czworogłowy uda',
                'secondary' => ['Łydki', 'Pośladki'],
                'image_prefix' => 'stationary_bike'
            ],
            [
                'name' => 'Orbitrek (Elliptical)',
                'description' => 'Trening cross-trainer angażujący całe ciało w ruchu eliptycznym. Płynny ruch chroni stawy, jednocześnie budując kondycję i angażując ramiona oraz plecy do pracy.',
                'tips' => 'Utrzymuj stabilny tułów. Aktywnie używaj ramion do popychania i ciągnięcia uchwytów, aby zmaksymalizować spalanie kalorii.',
                'category' => 'Cardio',
                'mechanicType' => 'cardio',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Pośladki',
                'secondary' => ['Czworogłowy uda', 'Najszerszy grzbietu', 'Barki - przód'],
                'image_prefix' => 'elliptical'
            ],
            [
                'name' => 'Wiosłowanie na ergometrze / wioślarzu (Rowing Machine)',
                'description' => 'Usiądź na siedzisku wioślarza ze stopami ustabilizowanymi w podnóżkach, napiętym korpusem i neutralnym kręgosłupem, chwytając drążek nachwytem. Rozpocznij w fazie chwytu (catch) z ugiętymi kolanami, lekkim pochyleniem tułowia w przód w zawiasie biodrowym oraz wyprostowanymi ramionami trzymającymi drążek, a następnie wykonaj dynamiczny wyprost nóg, lekki odchyl tułowia w biodrach i przyciągnij drążek w stronę dolnej części klatki piersiowej/nadbrzusza ze ściągniętymi łopatkami i łokciami prowadzonymi w tył, po czym płynnie wróć do pozycji wyjściowej.',
                'tips' => 'Rozpoczynaj napęd od wyprostu nóg, utrzymuj neutralny kręgosłup i napięty korpus przez cały ruch oraz prowadź drążek po równej linii bez zaokrąglania pleców.',
                'category' => 'Cardio',
                'mechanicType' => 'cardio',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Najszerszy grzbietu',
                'secondary' => ['Czworogłowy uda', 'Pośladki', 'Tył uda (Kulszowo-goleniowe)', 'Górna część pleców', 'Barki - tył', 'Biceps', 'Prosty brzucha'],
                'image_prefix' => 'rowing_machine',
            ],
            [
                'name' => 'Schody (Stair Climber)',
                'description' => 'Wejdź na ruchome stopnie maszyny schodowej, utrzymując wyprostowaną, lekko pochyloną w przód sylwetkę, napięty korpus i neutralny kręgosłup, z dłońmi delikatnie opartymi na poręczach dla asekuracji. Wykonuj płynny, ciągły krok naprzemienny z pełnym przeniesieniem ciężaru na stopień i wyprostem biodra w fazie wejścia, bez podpierania się całym ciężarem na rękach ani skracania zakresu ruchu.',
                'tips' => 'Traktuj poręcze wyłącznie jako lekką stabilizację i opieraj całe stopy na stopniach, unikając pochylania się na łokciach oraz garbienia odcinka piersiowego.',
                'category' => 'Cardio',
                'mechanicType' => 'cardio',
                'movementPattern' => 'other',
                'loadType' => Machine::LOAD_STANDARD,
                'primary' => 'Pośladki',
                'secondary' => ['Czworogłowy uda', 'Tył uda (Kulszowo-goleniowe)', 'Łydki', 'Prosty brzucha'],
                'image_prefix' => 'stair_climber',
                'incrementStep' => 1.0,
            ],
        ];

        // --- PĘTLA GENERUJĄCA MASZYNY ---
        $machineRepo = $manager->getRepository(Machine::class);

        foreach ($machinesList as $data) {
            // Jeśli maszyna już istnieje w bazie — pomijamy, nie nadpisujemy
            if ($machineRepo->findOneBy(['name' => $data['name']])) {
                continue;
            }

            $machine = new Machine();

            $prefix = $data['image_prefix'] ?? 'default_machine';
            $imageStart = $prefix . '_start.jpg';
            $imageEnd = $prefix . '_end.jpg';

            $machine->setName($data['name'])
                ->setDescription($data['description'] ?? '')
                ->setTips($data['tips'] ?? '')
                ->setImageStart($imageStart)
                ->setImageEnd($imageEnd)
                ->setCategory($data['category'] ?? 'Maszyny')
                ->setMechanicType($data['mechanicType'])
                ->setMovementPattern($data['movementPattern'] ?? 'other')
                ->setLoadType($data['loadType'] ?? Machine::LOAD_STANDARD);

            if (isset($data['incrementStep'])) {
                $machine->setIncrementStep($data['incrementStep']);
            } else {
                $machine->setIncrementStep(2.5);
            }

            if (isset($data['primary']) && isset($muscleEntities[$data['primary']])) {
                $machine->addPrimaryMuscle($muscleEntities[$data['primary']]);
            }

            if (isset($data['secondary'])) {
                foreach ($data['secondary'] as $secMuscle) {
                    if (isset($muscleEntities[$secMuscle])) {
                        $machine->addSecondaryMuscle($muscleEntities[$secMuscle]);
                    }
                }
            }

            $manager->persist($machine);
        }

        $manager->flush();
    }
}
