@component('mail::message')

<p style="text-align: center;">
    <img src="https://site-dt-app-production-e69724207a1f.herokuapp.com/templates/logo.png" 
         alt="Logo" width="150" style="margin-bottom: 20px;">
</p>

# Suicide des tickets - Export

Bonjour,

Veuillez trouver en pièce jointe **l’export des tickets du {{ $date }}**.

@if (now()->isFriday())
> ⚠️ Dernier export de la semaine
@endif

Merci,  
L’équipe it



---

DAKAR-TERMINAL
@endcomponent
