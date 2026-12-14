import { getElementByIdOrThrow } from "../../assertions";
import type { Paginator } from "../../types/map/sharedBetweenComponents";

/**
 * This component is about data publication total count and current page's number of results.
 */
export class ResultsMetadata {
    resultsMetadataElement: HTMLElement;
    totalCount: HTMLParagraphElement;
    currentCount: HTMLParagraphElement;
    constructor() {
        this.resultsMetadataElement = getElementByIdOrThrow("results-metadata");
        this.totalCount = this.createMetadataElement("total-count");
        this.currentCount = this.createMetadataElement("current-count");
        this.setDefaultState();
    }

    private createMetadataElement(name: string): HTMLParagraphElement {
        const metadataElement = document.createElement("p");
        metadataElement.className = "metadata-text";
        const divElement = document.createElement("div");
        divElement.id = name;
        divElement.appendChild(metadataElement);
        this.resultsMetadataElement.append(divElement);
        return metadataElement;
    }
    public updateMetadata(paginator: Paginator) {
        if (paginator.totalCount === 0) {
            this.totalCount.textContent = this.createValueInTotalCount(0);
            this.currentCount.textContent = "";
            return;
        }

        this.totalCount.textContent = this.createValueInTotalCount(
            paginator.totalCount,
        );

        this.currentCount.textContent = this.createValueInCurrentCount({
            min: (paginator.currentPage - 1) * paginator.perPage + 1,
            max:
                (paginator.currentPage - 1) * paginator.perPage +
                paginator.resultsCount,
        });
    }
    public removeMetadata() {
        this.setDefaultState();
    }
    private createValueInTotalCount(value: number) {
        return `Data publications found: ${value}`;
    }
    private createValueInCurrentCount({
        min,
        max,
    }: {
        min: number;
        max: number;
    }) {
        return `Currently displayed: ${min} - ${max}`;
    }
    private setDefaultState() {
        this.totalCount.textContent = "";
        this.currentCount.textContent = "";
    }
}
