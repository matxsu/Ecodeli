<?php
function generatePagination($currentPage, $totalPages, $urlPattern) {
    $pagination = '<div class="pagination">';
    
    // Bouton précédent
    if ($currentPage > 1) {
        $pagination .= '<a href="' . sprintf($urlPattern, $currentPage - 1) . '">« Précédent</a>';
    }
    
    // Pages numérotées
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);
    
    if ($start > 1) {
        $pagination .= '<a href="' . sprintf($urlPattern, 1) . '">1</a>';
        if ($start > 2) {
            $pagination .= '<span>...</span>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $pagination .= '<a href="#" class="active">' . $i . '</a>';
        } else {
            $pagination .= '<a href="' . sprintf($urlPattern, $i) . '">' . $i . '</a>';
        }
    }
    
    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $pagination .= '<span>...</span>';
        }
        $pagination .= '<a href="' . sprintf($urlPattern, $totalPages) . '">' . $totalPages . '</a>';
    }
    
    // Bouton suivant
    if ($currentPage < $totalPages) {
        $pagination .= '<a href="' . sprintf($urlPattern, $currentPage + 1) . '">Suivant »</a>';
    }
    
    $pagination .= '</div>';
    return $pagination;
} 