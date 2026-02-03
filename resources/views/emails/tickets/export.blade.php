@component('mail::message')

<p style="text-align: center;">
    <img src="https://site-dt-app-production-e69724207a1f.herokuapp.com/templates/logo.png" 
         alt="Logo" width="150" style="margin-bottom: 20px;">
</p>

# Export quotidien des tickets

Bonjour,

Veuillez trouver en pièce jointe **l’export des tickets du {{ $date }}**.

@if (now()->isFriday())
> ⚠️ Dernier export de la semaine
@endif

Merci,  
L’équipe support

@component('mail::button', ['url' => 'https://site-dt-production-98050a853413.herokuapp.com/demat'])
LIEN D'ACCÈS PLATEFORME
@endcomponent



---

DAKAR-TERMINAL
@endcomponent
