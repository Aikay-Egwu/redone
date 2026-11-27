export interface CommandPaletteProject {
    id: number;
    name: string;
    organisation_id: number | null;
    organisation: { id: number; name: string } | null;
}

export interface CommandPaletteOrganisation {
    id: number;
    name: string;
}

export interface CommandPaletteData {
    projects: CommandPaletteProject[];
    organisations: CommandPaletteOrganisation[];
}

export interface SearchTaskResult {
    id: number;
    title: string;
    status: string;
    priority: string;
    project: { id: number; name: string } | null;
}

export interface SearchProjectResult {
    id: number;
    name: string;
    organisation: { id: number; name: string } | null;
}

export interface SearchOrganisationResult {
    id: number;
    name: string;
}

/**
 * Filter values are validated by StoreSavedViewRequest, so every entry is a
 * scalar or an array of scalars.
 */
export type SavedViewFilterValue = string | number | boolean | string[] | null;

export interface SearchSavedViewResult {
    id: number;
    name: string;
    filters: Record<string, SavedViewFilterValue>;
}

export interface SearchResults {
    tasks: SearchTaskResult[];
    projects: SearchProjectResult[];
    organisations: SearchOrganisationResult[];
    saved_views: SearchSavedViewResult[];
}
