import {
    assertNotNull,
    getElementByIdOrThrow,
    throwWhenCallBackNotInitialized,
} from "../../assertions";
import type { Paginator } from "../../types/map/sharedBetweenComponents";
import { LEFT_ARROW_ICON, RIGHT_ARROW_ICON } from "./icons";

/**
 * In this component, we handle pagination of result list. This is a separate component, to decrease complexity.
 */
export class Pagination {
    paginateElement: HTMLElement;
    paginator: Paginator | null = null;
    range: {
        rangeUnilateral: number;
        lowerRange: number;
        upperRange: number;
        rangeShown: number;
        count: number;
        currentPage: number;
    } | null = null;
    public onPageChange: (page: number) => Promise<void> | void =
        throwWhenCallBackNotInitialized;
    constructor() {
        const paginateElement = getElementByIdOrThrow("results-pagination");
        this.paginateElement = paginateElement;
    }

    public setArgs(paginator: Paginator) {
        this.paginator = paginator;
        this.getRange();
    }

    public setHandlerfn({
        onPageChange,
    }: {
        onPageChange: (page: number) => Promise<void>;
    }): void {
        this.onPageChange = onPageChange;
    }

    public populate() {
        // We want to remove the previous set of buttons,
        // so that we have a smooth transition to the new ones
        this.resetButtonList();

        assertNotNull(this.range, `Range should not be null. This is a bug.`);
        this.setButton(
            "map-datapublication-pagination-button map-datapublication-pagination-button-last-left",
            LEFT_ARROW_ICON,
            { toPage: this.range.currentPage - 1 },
        );

        // if total count is less than the given range
        // plus the last and first page
        // then just display all
        if (this.range.count <= this.range.rangeShown + 2) {
            for (let i = 1; i <= this.range.count; i++) {
                if (i === this.range.currentPage) {
                    this.setButton(
                        "map-datapublication-pagination-button map-datapublication-pagination-button-active-page",
                        i + "",
                        { toPage: i },
                    );
                } else {
                    this.setButton(
                        "map-datapublication-pagination-button",
                        i + "",
                        {
                            toPage: i,
                        },
                    );
                }
            }
            // if total count is more than the given range
            // plus the last and first page
            // Then we don't want to display all
        } else {
            if (this.range.currentPage === 1) {
                this.setButton(
                    "map-datapublication-pagination-button map-datapublication-pagination-button-active-page",
                    "1",
                    { toPage: 1 },
                );
            } else {
                this.setButton("map-datapublication-pagination-button", "1", {
                    toPage: 1,
                });
            }

            // If there are more steps than range between 1 and lower range, then show "..."

            if (this.range.lowerRange > 1 + this.range.rangeUnilateral) {
                this.setButton(
                    "map-datapublication-pagination-button btn-disabled !bg-primary-200",
                    "...",
                    { toPage: undefined },
                );
            }

            // show the range

            for (
                let i = this.range.lowerRange;
                i < this.range.upperRange + 1;
                i++
            ) {
                // if the count is not equal or over or under the first and last page then show
                // (because we substract and add to a number over/undercount will be the case)

                if (!(i <= 1) && !(i >= this.range.count)) {
                    if (i == this.range.currentPage) {
                        this.setButton(
                            "map-datapublication-pagination-button map-datapublication-pagination-button-active-page",
                            i + "",
                            { toPage: i },
                        );
                    } else {
                        this.setButton(
                            "map-datapublication-pagination-button",
                            i + "",
                            {
                                toPage: i,
                            },
                        );
                    }
                }
            }
            // if there are more steps from upper range to total count
            // than the number of range, then show "..."

            if (
                this.range.upperRange + this.range.rangeUnilateral <
                this.range.count
            ) {
                this.setButton(
                    "map-datapublication-pagination-button btn-disabled !bg-primary-200",
                    "...",
                    { toPage: undefined },
                );
            }

            if (this.range.count == this.range.currentPage) {
                this.setButton(
                    "map-datapublication-pagination-button map-datapublication-pagination-button-active-page",
                    this.range.count + "",
                    {
                        toPage: this.range.count,
                    },
                );
            } else {
                this.setButton(
                    "map-datapublication-pagination-button",
                    this.range.count + "",
                    {
                        toPage: this.range.count,
                    },
                );
            }
        }
        this.setButton(
            "map-datapublication-pagination-button map-datapublication-pagination-button-last-right",
            RIGHT_ARROW_ICON,
            { toPage: this.range.currentPage + 1 },
        );
    }

    private setButton(
        classAttribute: string,
        text: string,
        { toPage }: { toPage: number | undefined },
    ): HTMLButtonElement {
        assertNotNull(this.range, `Range should not be null. This is a bug.`);

        const a = document.createElement("a");
        const button = document.createElement("button");
        button.setAttribute("class", classAttribute);
        button.innerHTML = text;
        if (toPage !== undefined) {
            toPage > this.range.count || toPage < 1
                ? button.setAttribute("disabled", "true")
                : button.addEventListener("click", async () => {
                      this.onPageChange(toPage);
                  });
        }

        a.appendChild(button);
        this.paginateElement.append(a);
        return button;
    }

    public resetButtonList() {
        while (this.paginateElement.firstChild) {
            this.paginateElement.firstChild.remove();
        }
    }
    public resetValues() {
        this.paginator = null;
        this.range = null;
    }
    public clear() {
        this.resetValues();
        this.resetButtonList();
    }
    private getRange() {
        assertNotNull(
            this.paginator,
            `Paginator arguments should have been populated. This is a bug.`,
        );
        const rangeUnilateral = 1;

        this.range = {
            rangeUnilateral: rangeUnilateral,
            lowerRange: this.paginator.currentPage - rangeUnilateral,
            upperRange: this.paginator.currentPage + rangeUnilateral,
            rangeShown: rangeUnilateral * 2 + 1,
            count: this.paginator.lastPage,
            currentPage: this.paginator.currentPage,
        };
    }
}
