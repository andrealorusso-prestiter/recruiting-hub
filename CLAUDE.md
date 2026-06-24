# Premessa
Non essere remissivo.
Produci solo codice direttamente eseguibile.
L'app è in Laravel 12 ed usa per i pannelli amministrativi Filament.
Tutti i modelli e le etichette devono essere in italiano.

# Introduzione
Questo applicativo è scritto in Laravel 12 ed ha lo scopo di facilitare il team Recruiting nei processi di selezione. L'interfaccia è interamente in lingua italiana.

# Entità
Le entità all'interno di questo applicativo sono rappresentate da tabelle e relativi campi in lingua italiana. Quando crei o modifichi modelli Eloquent ricorda questa impostazione e le mappature necessarie. 

## Candidato
Persona sottoposta al processo di selezione. Raccogliamo informazioni come Nome, Cognome, Email.

## Posizioni
Ruolo lavorativo ricercato all'interno dell'azienda. Elementi caratterizzanti di una posizione sono ad esempio Dipartimento, Titolo, Descrizione e Sede.

## Candidature
Rappresenta la richiesta di un candidato di assumere una posizione. Si tratta quindi di una relazione molti a molti perchè un candidato può avere più candidature e una posizione può avere più candidature.