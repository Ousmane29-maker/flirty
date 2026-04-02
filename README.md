# Flirty - Web Dating Application

**link** : [https://fliirty.alwaysdata.net](https://fliirty.alwaysdata.net) 

This project is a modern web dating application built with Symfony. It focuses on authentic connections through a clean, minimalist, and high-performance user interface.

## Front-End Architecture

The styling follows a modular CSS approach to ensure scalability and maintainability across the development team.

### CSS Organization

Styles are divided into three main layers located in the `assets/css/` directory:

1. **theme.css**: Contains the Design System (color palette, typography, spacing variables, and global resets).
2. **components.css**: Includes reusable UI elements such as the Navigation Bar, Footer, and Cards.
3. **landing.css**: Contains styles strictly dedicated to the homepage.

### Design System Variables

To maintain visual consistency, always use the defined CSS variables instead of hardcoded values:

* **Primary Color**: `var(--primary)` (#FF6B6B) - Used for main actions and branding.
* **Accent Color**: `var(--accent)` (#4ECDC4) - Used for highlights and secondary elements.
* **Surface Colors**: `var(--white)` and `var(--gray-light)` for backgrounds and sections.
* **Transitions**: Use `var(--transition)` for all hover and interactive effects.

## UI Components Guide

### Buttons

We use class composition for buttons. You must always combine the base `.btn` class (structure) with a specific variant class (skin).

| Button Type | HTML Classes | Usage |
| :--- | :--- | :--- |
| Primary | `btn btn-main` | Main call-to-action (e.g., Register, Submit). |
| Secondary | `btn btn-outline` | Secondary actions (e.g., Login, Cancel). |
| Inverted | `btn btn-white` | Used on dark or colorful backgrounds for contrast. |

**Example:**
`<a href="/register" class="btn btn-main">Get Started</a>`

### Utility Classes

* **.text-gradient**: Applies the brand's linear gradient to text elements.
* **.container**: Standardizes horizontal alignment and maximum width (1200px).
* **.text-primary**: Forces the text color to the brand's primary red/coral.

## Development Guidelines

1. **No Inline Styles**: All styling must be handled via CSS files.
2. **Component Scoping**: If a component is used on more than one page, its style belongs in `components.css`.
3. **Semantic HTML**: Use correct tags (`header`, `main`, `section`, `footer`) to ensure SEO and accessibility.
4. **Responsive Design**: Mobile-first media queries are located at the bottom of each CSS file.
5. **Global Components**: The Footer is static and inherited by everyone. The Navigation Bar is also global but features two modes:
   - **Homepage Mode**: Transparent and absolute (auto-detected).
   - **Standard Mode**: Solid background (default for all other pages).
   *Note: You don't need to re-import the Navbar; it handles the switch automatically based on the route. (ToDo)*
6. **Content Injection**: When creating a new page, only the `{% block body %}` and `{% block stylesheets %}` sections need to be populated.

## Project Contributors
    KESOX
* DIA Ousmane 
* HAMIDOUNI Kaël
* RAJONHARISOA Sanda Johns
* LEVERT Ethan
* QIN Xiao 
