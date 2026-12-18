import {
    INSIDE,
    OVERLAPPING,
    type GeoFeatureResultSet,
} from "../../types/map/resultSet";
import { SearchResultsList } from "./searchResultsList.js";
import { MenuButtons } from "./menuButtons";
import { MapView } from "./mapView";
import type { GeoFeatureDataPublications } from "../../types/map/datapublication";
import { Pagination } from "./pagination";
import { cloneDeep } from "lodash";
import { ResultsMetadata } from "./resultsMetadata";
import { getIdForTreeKeyword, KeywordTree } from "./keywordTree";
import { FreeTextSearchQueryField } from "./freeTextSearchQueryField";
import { ActiveTextFilters } from "./activeTextFilters";
import { StartScreen } from "./startScreen";
import { getElementByIdOrThrow } from "../../assertions";
import {
    FREE_TEXT_SEARCH_QUERY,
    TREE_KEYWORD,
    type ActiveTextFilterInfo,
    type FreeTextSearchQueryInfo,
    type TextFilters,
    type TreeKeywordInfo,
} from "../../types/map/textFilters";
import {
    getDefaultResultSetTab,
    KEYWORDS,
    LAT_LONG_RANGE,
    RESULTS,
} from "./config";
import type {
    BoundingBox,
    Facets,
    Paginator,
} from "../../types/map/sharedBetweenComponents";
import { SidebarTabs } from "./sidebarTabs";

const BOUNDING_BOX_OF_THE_WORLD: BoundingBox = [
    LAT_LONG_RANGE.MIN.LONG,
    LAT_LONG_RANGE.MIN.LAT,
    LAT_LONG_RANGE.MAX.LONG,
    LAT_LONG_RANGE.MAX.LAT,
];

const LOADING_SCREEN_ID = "loading-screen-overlay" as const;
type ActiveTextFilterMap = Map<string, ActiveTextFilterInfo>;
type SearchFilter = {
    boundingBox: BoundingBox | undefined;
    page: number;
    pageSize: 10;
    /**
     * We want to keep order of active filters,
     *  without differentiating between keywords or free text search arguments.
     */
    activeTextFilters: ActiveTextFilterMap;
};

const DEFAULT_SEARCH_FILTERS: SearchFilter = {
    boundingBox: undefined,
    page: 1,
    pageSize: 10,
    activeTextFilters: new Map(),
} as const;

export class MapController {
    // UI elements
    //list of results on sidebar
    searchResultsList: SearchResultsList;
    // keyword tree on sidebar
    keywordTree: KeywordTree;
    // tabs for toggling between list of results and keyword tree
    sidebarTabs: SidebarTabs;
    mapView: MapView;
    pagination: Pagination;
    resultsMetadata: ResultsMetadata;
    activeTextFilters: ActiveTextFilters;
    startScreen: StartScreen;
    // buttons regarding spatial filtering setting
    menuButtons: MenuButtons;
    loadingScreen: HTMLElement;

    // State
    resultSetActiveTab: GeoFeatureResultSet = getDefaultResultSetTab();
    results: GeoFeatureDataPublications | null = null;
    searchFilters: SearchFilter = cloneDeep(DEFAULT_SEARCH_FILTERS);
    paginator: Paginator | null = null;
    facets: Facets = {};

    constructor() {
        this.mapView = new MapView();
        this.searchResultsList = new SearchResultsList();
        this.pagination = new Pagination();
        this.resultsMetadata = new ResultsMetadata();
        this.keywordTree = new KeywordTree();
        this.activeTextFilters = new ActiveTextFilters();
        this.startScreen = new StartScreen();
        this.menuButtons = new MenuButtons();
        this.sidebarTabs = new SidebarTabs();

        // Callbacks
        this.mapView.setHandlerfn({
            onFeatureHoverOn: this.handleFeatureHoverOn,
            onFeatureHoverOut: this.handleFeatureHoverOut,
        });

        this.searchResultsList.setHandlerfn({
            onFeatureHoverOn: this.handleFeatureHoverOn,
            onFeatureHoverOut: this.handleFeatureHoverOut,
        });
        this.pagination.setHandlerfn({
            onPageChange: async (page) => this.handlePageChange(page),
        });

        this.keywordTree.setHandlerfn({
            onTreeKeywordFilterAdd: async (
                args: TreeKeywordInfo,
            ): Promise<void> => {
                await this.handleTreeKeywordFilterAdd(args);
            },
            onTreeKeywordFilterRemove: async (args: {
                id: string;
            }): Promise<void> => {
                await this.handleTreeKeywordFilterRemove(args);
            },
            onTreeToggle: async (e: JQuery.ClickEvent): Promise<boolean> => {
                let isConfirmed = true;
                if (this.hasActiveFilters()) {
                    const text = `Your currently selected filters will be removed when you switch trees.`;
                    isConfirmed = confirm(text);
                    !isConfirmed
                        ? e.preventDefault()
                        : await this.removeAllFilters();
                }
                return isConfirmed;
            },
        });
        this.activeTextFilters.setHandlerfn({
            onActiveTreeKeywordFilterRemove: async (args: {
                id: string;
            }): Promise<void> => {
                await this.handleTreeKeywordFilterRemove(args);
            },
            onActiveFreeTextSearchQueryRemove: async (args: {
                id: string;
            }): Promise<void> => {
                await this.handleFreeTextSearchQueryRemove(args);
            },
            onActiveTextFilterRemoveAll: async () => {
                await this.handleRemoveAllTextFilters();
            },
        });
        this.menuButtons.setHandlerfn({
            onEnableDrawing: () => {
                this.handleEnableDrawing();
                return;
            },
            onCompleteDrawing: async () => {
                await this.handleCompleteDrawing();
                return !!this.searchFilters.boundingBox;
            },
            onRemoveDrawing: async () => {
                await this.handleRemoveDrawing();
            },
            onSpatialFilterSetting: (type: GeoFeatureResultSet) => {
                switch (type) {
                    case INSIDE:
                        this.handleinsideFilterActivation();
                        break;
                    case OVERLAPPING:
                        this.handleOverlappingFilterActivation();
                        break;
                }
            },
        });
        this.loadingScreen = getElementByIdOrThrow(LOADING_SCREEN_ID);
        this.addRedirectionWarning();
    }
    public async init(): Promise<void> {
        ({ facets: this.facets } = await this.getResponse());
        await this.keywordTree.init(this.facets);
    }

    // Methods about requests and populating

    private async populateWithResults() {
        ({
            data: this.results,
            meta: this.paginator,
            facets: this.facets,
        } = await this.getResponse());

        const keywords: TextFilters = getTreeKeywordFiltersAsRequestArgs(
            this.searchFilters.activeTextFilters,
        );

        this.keywordTree.updateTrees(this.facets, keywords);

        this.mapView.drawDataPublications(this.results);
        this.searchResultsList.populate(this.results, {
            includeIcons: !!this.searchFilters.boundingBox,
        });

        this.pagination.setArgs(this.paginator);
        this.pagination.populate();

        this.resultsMetadata.updateMetadata(this.paginator);

        this.mapView.setSpatialFilterSettingLayers(this.resultSetActiveTab);
        this.searchResultsList.filterBasedOnSpatialFilterSetting(
            this.resultSetActiveTab,
        );
    }

    public async getResponse(): Promise<{
        data: GeoFeatureDataPublications;
        meta: Paginator;
        facets: Facets;
    }> {
        const boundingBox: BoundingBox =
            this.searchFilters.boundingBox || BOUNDING_BOX_OF_THE_WORLD;
        const params = new URLSearchParams({
            boundingBox: "[" + boundingBox + "]",
            page: this.searchFilters.page.toString(),
            pageSize: this.searchFilters.pageSize.toString(),
            keywords: JSON.stringify(
                getTreeKeywordFiltersAsRequestArgs(
                    this.searchFilters.activeTextFilters,
                ),
            ),
        });
        getFreeTextSearchQueryList(
            this.searchFilters.activeTextFilters,
        ).forEach((text) => {
            params.append("freeText[]", text);
        });
        const route = "/api/geoJsonDataPublications?" + params;

        const response: Response = await fetch(route, {
            method: "GET",
        });
        if (!response.ok) {
            throw new Error(
                "The response failed with status: " +
                    response.status +
                    " - " +
                    response.statusText,
            );
        }

        const { data, meta, facets } = await response.json();
        return { data, meta, facets };
    }

    // Methods about interactions
    public handleinsideFilterActivation() {
        this.setResultSetActivatedTab(INSIDE);
    }
    public handleOverlappingFilterActivation() {
        this.setResultSetActivatedTab(OVERLAPPING);
    }

    public handleEnableDrawing() {
        this.searchFilters.boundingBox = undefined;
        this.mapView.removeBoundingBox();

        // Start spatial filtering draw
        this.mapView.setDrawingEnable(true);
    }

    public async handleCompleteDrawing() {
        this.mapView.setDrawingEnable(false);

        this.searchFilters.boundingBox = getBoundingBoxWithDefaults(
            this.mapView.drawBoundingBox(),
        );

        if (!this.searchFilters.boundingBox) {
            await this.resetAndRePopulateAfterUpdate();
            return;
        }
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
        this.sidebarTabs.setSidebarTabActive(RESULTS);
    }

    public async handleRemoveDrawing() {
        this.searchFilters.boundingBox = undefined;

        await this.resetAndRePopulateAfterUpdate();

        this.mapView.setDrawingEnable(false);
    }

    public handleFeatureHoverOn = ({
        doi,
        resultSet,
        scroll,
    }: {
        doi: string;
        resultSet?: GeoFeatureResultSet;
        scroll?: true;
    }) => {
        const activeResultSet = resultSet ?? this.resultSetActiveTab;
        this.mapView.setMarkersStyle({
            doi,
            resultSet: activeResultSet,
            highlightOrReset: "highlight",
        });
        this.searchResultsList.highlight(doi, { scroll: scroll ?? false });
    };

    public handleFeatureHoverOut = ({
        doi,
        resultSet,
    }: {
        doi: string;
        resultSet?: GeoFeatureResultSet;
    }) => {
        const activeResultSet = resultSet ?? this.resultSetActiveTab;

        this.mapView.setMarkersStyle({
            doi,
            resultSet: activeResultSet,
            highlightOrReset: "reset",
        });
        this.searchResultsList.removeHighlight(doi);
    };

    private async handlePageChange(page: number) {
        this.searchFilters.page = page;
        await this.resetAndRePopulateAfterUpdate({
            except: "page",
        });
    }

    public async handleFreeTextSearchQueryAdd({
        value,
    }: FreeTextSearchQueryInfo) {
        const id = createIdForFreeTextSearchQuery();
        this.searchFilters.activeTextFilters.set(id, {
            value,
            id,
            type: FREE_TEXT_SEARCH_QUERY,
        });

        this.activeTextFilters.addTextFilter({
            id,
            value,
            type: FREE_TEXT_SEARCH_QUERY,
        });
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
        this.sidebarTabs.setSidebarTabActive(RESULTS);
    }

    private async handleFreeTextSearchQueryRemove({ id }: { id: string }) {
        this.searchFilters.activeTextFilters.delete(id);
        this.activeTextFilters.removeActiveTextFilter({ id });
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
    }

    private async handleRemoveAllTextFilters() {
        this.searchFilters.activeTextFilters = new Map();

        this.activeTextFilters.removeAllActiveTextFilters();
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
    }

    private async handleTreeKeywordFilterAdd({
        name,
        value,
        displayName,
    }: TreeKeywordInfo) {
        const id = getIdForTreeKeyword({ value, name });
        this.searchFilters.activeTextFilters.set(id, {
            value,
            name,
            id,
            displayName,
            type: TREE_KEYWORD,
        });

        this.activeTextFilters.addTextFilter({
            id,
            name,
            value,
            displayName,
            type: TREE_KEYWORD,
        });
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
    }

    private async handleTreeKeywordFilterRemove(args: {
        id: string;
    }): Promise<void> {
        this.activeTextFilters.removeActiveTextFilter(args);
        this.searchFilters.activeTextFilters.delete(args.id);
        await this.resetAndRePopulateAfterUpdate({
            except: "boundingBox",
        });
    }
    // Warning
    private addRedirectionWarning() {
        const listViewTab = getElementByIdOrThrow("list-view-tab");
        listViewTab.addEventListener("click", (e: Event) => {
            if (this.hasActiveFilters()) {
                const text = `Switching to the list view will not transfer your applied filters in the map view. 
            \nDo you want to proceed?`;
                if (!confirm(text)) {
                    e.preventDefault();
                }
            }
        });
    }

    // Other methods

    private setResultSetActivatedTab(
        resultSetActivatedTab: GeoFeatureResultSet,
    ) {
        this.resultSetActiveTab = resultSetActivatedTab;
        this.searchResultsList.filterBasedOnSpatialFilterSetting(
            resultSetActivatedTab,
        );
        this.mapView.setSpatialFilterSettingLayers(resultSetActivatedTab);
    }

    /**
     * Reset and populate after an update in filters.
     * In some cases, we want to not reset drawn bounding box
     * or page information.
     */
    private async resetAndRePopulateAfterUpdate(
        opts: { except: "boundingBox" | "page" } | undefined = undefined,
    ) {
        this.resetComponentsAndData(opts);
        await this.populateBasedOnActiveFilters();
    }

    private async removeAllFilters() {
        this.searchFilters.boundingBox = undefined;
        this.searchFilters.activeTextFilters = new Map();

        await this.resetAndRePopulateAfterUpdate();
    }
    /**
     * We reset parts of the map, after an update in filters.
     */
    private resetComponentsAndData(opts?: { except: "boundingBox" | "page" }) {
        this.mapView.removeAllLayers(
            // In cases of preserving bounding box information and page information,
            // we want to keep the bounding box drawn
            opts ? { except: "rectangle" } : undefined,
        );
        this.searchResultsList.resetList();
        this.resultsMetadata.removeMetadata();
        if (this.searchFilters.activeTextFilters.size === 0) {
            this.activeTextFilters.removeAllActiveTextFilters();
            if (!this.searchFilters.boundingBox) this.menuButtons.reset();
        }
        // If no filters are present,
        // we have to make sure that pagination elements get removed.
        if (!this.hasActiveFilters()) {
            this.pagination.clear();
        }
        // When we have change in page, we don't want to reset the page,
        // since this is the new filter value!
        if (opts?.except !== "page") {
            this.resetPage();
        }
        this.paginator = null;
        this.results = null;
        this.facets = {};
    }

    private resetPage() {
        this.searchFilters.page = DEFAULT_SEARCH_FILTERS.page;
        return;
    }
    private hasActiveFilters(): boolean {
        const filters = this.searchFilters;
        if (filters.boundingBox) return true;
        if (filters.activeTextFilters.size !== 0) return true;
        return false;
    }

    private async populateBasedOnActiveFilters() {
        this.showLoadingScreen({ show: true });

        if (!this.hasActiveFilters()) {
            this.activeTextFilters.removeAllActiveTextFilters();
            ({ facets: this.facets } = await this.getResponse());
            this.keywordTree.updateTrees(this.facets, {});
            this.sidebarTabs.setSidebarTabActive(KEYWORDS);
        } else {
            await this.populateWithResults();
        }
        this.showLoadingScreen({ show: false });
    }
    private showLoadingScreen({ show }: { show: true | false }) {
        this.loadingScreen.hidden = !show;
    }
}

const mapController = new MapController();
await mapController.init();
const searchTextField = new FreeTextSearchQueryField(mapController);

function createIdForFreeTextSearchQuery() {
    const id = "freeText" + "_" + crypto.randomUUID();
    return id;
}
// We want to make sure that if the user selects a line instead of a box,
// that they get results for a small bounding box, instead of no results.
function getBoundingBoxWithDefaults(
    bbox: BoundingBox | undefined,
): BoundingBox | undefined {
    if (!bbox) return bbox;
    const bboxWithDefaults: BoundingBox = [...bbox];
    const minValue = 0.00001;
    if (bbox[0] === bbox[2]) {
        // if extending the highest longitude goes beyond the max longitude,
        // then move the lowest longitude
        if (bbox[2] + minValue > BOUNDING_BOX_OF_THE_WORLD[2]) {
            bboxWithDefaults[0] = bbox[0] - minValue;
        } else {
            bboxWithDefaults[2] = bbox[2] + minValue;
        }
    }
    if (bbox[1] === bbox[3]) {
        // if extending the highest latitude goes beyond the max latitude,
        // then move the lowest latitude
        if (bbox[3] + minValue > BOUNDING_BOX_OF_THE_WORLD[3]) {
            bboxWithDefaults[1] = bbox[1] - minValue;
        } else {
            bboxWithDefaults[3] = bbox[3] + minValue;
        }
    }
    return bboxWithDefaults;
}

function getFreeTextSearchQueryList(
    activeTextFilters: ActiveTextFilterMap,
): string[] {
    const freeText = [];
    for (const [_, metadata] of activeTextFilters) {
        if (metadata.type !== FREE_TEXT_SEARCH_QUERY) continue;
        freeText.push(metadata.value);
    }
    return freeText;
}
function getTreeKeywordFiltersAsRequestArgs(
    activeTextFilters: ActiveTextFilterMap,
): TextFilters {
    const keywords: TextFilters = {};
    for (const [_, metadata] of activeTextFilters) {
        if (metadata.type !== TREE_KEYWORD) continue;
        const values = keywords[metadata.name];
        keywords[metadata.name] = values
            ? [...values, metadata.value]
            : [metadata.value];
    }
    return keywords;
}
